<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Action;

use Netgen\InformationCollection\API\Exception\ActionFailedException;
use Netgen\InformationCollection\API\Exception\EmailNotSentException;
use Netgen\InformationCollection\API\Factory\EmailContentFactoryInterface;
use Netgen\InformationCollection\API\MailerInterface;
use Netgen\InformationCollection\API\Value\DataTransfer\EmailContent;
use Netgen\InformationCollection\API\Value\Event\InformationCollected;
use Netgen\InformationCollection\Core\Factory\UploadedFiles;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class EmailAction extends BaseEmailAction
{
    private const FILE_NOT_SENT = 'Your file could not be sent. Please try again later or contact us directly.';

    /**
     * {@inheritdoc}
     */
    public static $defaultName = 'email';

    /**
     * @var \Symfony\Contracts\Translation\TranslatorInterface|null
     */
    private $translator;

    public function __construct(
        MailerInterface $mailer,
        EmailContentFactoryInterface $factory,
        ?TranslatorInterface $translator = null
    ) {
        parent::__construct($mailer, $factory);

        $this->translator = $translator;
    }

    /**
     * Uploaded files are not stored, they only go out with this mail. When they do not, the form gets an error,
     * so that the visitor is not thanked for a file that nobody receives.
     *
     * {@inheritdoc}
     */
    public function act(InformationCollected $event): void
    {
        try {
            parent::act($event);
        } catch (ActionFailedException $e) {
            if ($this->getUploadedFiles($event) !== []) {
                $this->addErrorToForm($event);
            }

            throw $e;
        }
    }

    /**
     * {@inheritdoc}
     */
    protected function afterSending(InformationCollected $event, EmailContent $emailData): void
    {
        $missing = count($this->getUploadedFiles($event)) - count($emailData->getAttachments());
        if ($missing > 0) {
            throw new ActionFailedException(
                static::$defaultName,
                sprintf(
                    'the mail was sent without %d uploaded file(s), and files are not stored. Switch on the setting action_config.email.attachments.enabled of netgen_information_collection, and attachments.content_types.%s if it is set',
                    $missing,
                    $event->getContentType()->identifier
                )
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    protected function throwException(EmailNotSentException $exception)
    {
        throw new ActionFailedException(static::$defaultName, $exception->getMessage());
    }

    /**
     * @return \eZ\Publish\Core\FieldType\Value[]
     */
    private function getUploadedFiles(InformationCollected $event): array
    {
        return UploadedFiles::inFields($event->getInformationCollectionStruct()->getFieldsData());
    }

    private function addErrorToForm(InformationCollected $event): void
    {
        $form = $event->getAdditionalParameters()['form'] ?? null;
        if (!$form instanceof FormInterface) {
            return;
        }

        $form->addError(new FormError(
            $this->translator !== null
                ? $this->translator->trans(self::FILE_NOT_SENT, [], 'netgen_information_collection_form')
                : self::FILE_NOT_SENT
        ));
    }
}
