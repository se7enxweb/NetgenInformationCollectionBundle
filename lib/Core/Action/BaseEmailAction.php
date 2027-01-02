<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Action;

use Ibexa\Core\FieldType\Value;
use Netgen\InformationCollection\API\Action\ActionInterface;
use Netgen\InformationCollection\API\Exception\ActionFailedException;
use Netgen\InformationCollection\API\Exception\EmailNotSentException;
use Netgen\InformationCollection\API\Exception\MissingValueException;
use Netgen\InformationCollection\API\Factory\EmailContentFactoryInterface;
use Netgen\InformationCollection\API\Value\DataTransfer\EmailContent;
use Netgen\InformationCollection\API\Value\Event\InformationCollected;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailerException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;
use Symfony\Component\Mime\MimeTypes;

use function file_get_contents;
use function is_readable;
use function pathinfo;
use function strtolower;

use const PATHINFO_EXTENSION;

/**
 * Sends a mail with the values of a form. What prevents the mail goes to the log as one line, and the visitor gets no error page.
 */
abstract class BaseEmailAction implements ActionInterface
{
    private MailerInterface $mailer;

    private EmailContentFactoryInterface $factory;

    public function __construct(MailerInterface $mailer, EmailContentFactoryInterface $factory)
    {
        $this->mailer = $mailer;
        $this->factory = $factory;
    }

    public function act(InformationCollected $event): void
    {
        try {
            $emailContent = $this->factory->build($event);
        } catch (MissingValueException $e) {
            // No recipient, sender or subject anywhere: no mail. The registry logs it, and the entry stays stored.
            $this->fail('building the message', $e->getMessage());
        }

        try {
            $message = $this->createMessage($emailContent);
        } catch (MimeException $e) {
            $this->fail('building the message', $e->getMessage());
        }

        try {
            $this->mailer->send($message);
        } catch (MailerException | MimeException $e) {
            $this->fail('sending the message', $e->getMessage());
        }

        $this->afterSending($event, $emailContent);
    }

    protected function afterSending(InformationCollected $event, EmailContent $emailContent): void
    {
    }

    /**
     * @throws \Netgen\InformationCollection\API\Exception\ActionFailedException
     *
     * @return never
     */
    private function fail(string $what, string $why): void
    {
        throw new ActionFailedException(static::$defaultName, (new EmailNotSentException($what, $why))->getMessage());
    }

    private function createMessage(EmailContent $emailContent): Email
    {
        $message = (new Email())
            ->from(...Address::createArray($emailContent->getSender()))
            ->to(...Address::createArray($emailContent->getRecipients()))
            ->subject($emailContent->getSubject())
            ->html($emailContent->getBody());

        foreach ($emailContent->getAttachments() as $attachment) {
            // Read the file now: a mail that waits in a queue is sent after the upload is gone
            $content = is_readable($attachment->inputUri) ? file_get_contents($attachment->inputUri) : false;
            if ($content === false) {
                $this->fail('building the message', 'an uploaded file cannot be read');
            }

            $message->attach($content, $attachment->fileName, $this->getMimeType($attachment));
        }

        return $message;
    }

    /**
     * An upload is saved under a name without an ending, so the type comes from the name the visitor's file has.
     */
    private function getMimeType(Value $file): string
    {
        if (!empty($file->mimeType)) {
            return $file->mimeType;
        }

        $extension = strtolower(pathinfo((string) $file->fileName, PATHINFO_EXTENSION));
        $types = $extension === '' ? [] : MimeTypes::getDefault()->getMimeTypes($extension);

        return $types[0] ?? 'application/octet-stream';
    }
}
