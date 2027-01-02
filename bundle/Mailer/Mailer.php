<?php

namespace Netgen\Bundle\InformationCollectionBundle\Mailer;

use Netgen\Bundle\InformationCollectionBundle\Exception\EmailNotSentException;
use Netgen\Bundle\InformationCollectionBundle\Value\EmailData;

class Mailer implements MailerInterface
{
    /**
     * @var \Swift_Mailer
     */
    protected $internalMailer;

    /**
     * Mailer constructor.
     *
     * @param \Swift_Mailer $internalMailer
     */
    public function __construct(\Swift_Mailer $internalMailer)
    {
        $this->internalMailer = $internalMailer;
    }

    /**
     * {@inheritdoc}
     */
    public function createAndSendMessage(EmailData $data)
    {
        $message = new \Swift_Message();

        try {
            $message->setTo($data->getRecipient());
        } catch (\Swift_RfcComplianceException $e) {
            throw new EmailNotSentException('recipient', $e->getMessage());
        }

        try {
            $message->setFrom($data->getSender());
        } catch (\Swift_RfcComplianceException $e) {
            throw new EmailNotSentException('sender', $e->getMessage());
        }

        $message->setSubject($data->getSubject());
        $message->setBody($data->getBody(), 'text/html');

        if ($data->hasAttachments()) {
            foreach ($data->getAttachments() as $attachment) {
                $message->attach(
                    new \Swift_Attachment(
                        $this->readFile($attachment->inputUri),
                        $attachment->fileName,
                        $attachment->mimeType
                    )
                );
            }
        }

        if (!$this->internalMailer->send($message)) {
            throw new EmailNotSentException('send', 'invalid mailer configuration?');
        }
    }

    /**
     * Reads the file now: a mail that waits in a queue is sent after the upload is gone.
     *
     * @param string $path
     *
     * @return string
     *
     * @throws \Netgen\Bundle\InformationCollectionBundle\Exception\EmailNotSentException
     */
    private function readFile($path)
    {
        $content = is_file($path) && is_readable($path) ? file_get_contents($path) : false;

        if ($content === false) {
            throw new EmailNotSentException('attachment', 'the uploaded file cannot be read');
        }

        return $content;
    }
}
