<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Mailer;

use Netgen\InformationCollection\API\Exception\EmailNotSentException;
use Netgen\InformationCollection\API\MailerInterface;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailerException;
use Symfony\Component\Mailer\MailerInterface as SfMailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;

class SymfonyMailerBasedMailer implements MailerInterface
{
    /**
     * @var \Symfony\Component\Mailer\MailerInterface
     */
    private $mailer;

    public function __construct(SfMailerInterface $mailer)
    {
        $this->mailer = $mailer;
    }

    /**
     * @throws \Netgen\InformationCollection\API\Exception\EmailNotSentException
     */
    public function sendEmail(Email $content): void
    {
        try {
            $this->mailer->send($content);
        } catch (MailerException | MimeException $e) {
            throw new EmailNotSentException('sending the message', $e->getMessage());
        }
    }
}
