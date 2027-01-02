<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Core\Action;

use eZ\Publish\API\Repository\Values\Content\Content;
use eZ\Publish\API\Repository\Values\Content\Field;
use eZ\Publish\API\Repository\Values\Content\Location;
use eZ\Publish\Core\FieldType\BinaryFile\Value as BinaryFileValue;
use eZ\Publish\Core\MVC\ConfigResolverInterface;
use eZ\Publish\Core\Repository\Values\ContentType\ContentType;
use eZ\Publish\Core\Repository\Values\ContentType\FieldDefinition;
use EzSystems\EzPlatformContentForms\Data\Content\FieldData;
use Netgen\InformationCollection\API\Events;
use Netgen\InformationCollection\API\Exception\MissingValueException;
use Netgen\InformationCollection\API\Factory\EmailContentFactoryInterface;
use Netgen\InformationCollection\API\Value\DataTransfer\EmailContent;
use Netgen\InformationCollection\API\Value\Event\InformationCollected;
use Netgen\InformationCollection\API\Value\InformationCollectionStruct;
use Netgen\InformationCollection\Core\Action\ActionRegistry;
use Netgen\InformationCollection\Core\Action\ConfigurationUtility;
use Netgen\InformationCollection\Core\Action\EmailAction;
use Netgen\InformationCollection\Core\Mailer\SymfonyMailerBasedMailer;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A form is sent: what reaches the mailer, and what reaches the log when there is no mail.
 *
 * @covers \Netgen\InformationCollection\Core\Action\BaseEmailAction
 * @covers \Netgen\InformationCollection\Core\Action\EmailAction
 * @covers \Netgen\InformationCollection\Core\Mailer\SymfonyMailerBasedMailer
 * @covers \Netgen\InformationCollection\API\Exception\EmailNotSentException
 * @covers \Netgen\InformationCollection\API\Value\Event\InformationCollected
 */
final class EmailActionTest extends TestCase
{
    public function testTheMailHasTheValuesOfTheForm(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->with(self::callback(static function (Email $email): bool {
            self::assertSame(['one@example.com', 'two@example.com'], self::addresses($email->getTo()));
            self::assertSame(['site@example.com'], self::addresses($email->getFrom()));
            self::assertSame('Contact', $email->getSubject());
            self::assertSame('<p>Hello</p>', $email->getHtmlBody());

            return true;
        }));

        // filtered lists of addresses may have gaps in their keys
        $log = $this->send($mailer, new EmailContent(
            [0 => 'one@example.com', 2 => 'two@example.com'],
            ['site@example.com'],
            'Contact',
            '<p>Hello</p>'
        ));

        self::assertSame([], $log);
    }

    public function testWithoutARecipientThereIsNoMailAndOneErrorInTheLog(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::never())->method('send');

        $log = $this->send($mailer, new MissingValueException('recipient'));

        self::assertCount(1, $log);
        self::assertSame('error', $log[0][0]);
        self::assertStringContainsString('recipient', $log[0][1]);
    }

    public function testARefusedMailIsOneErrorInTheLogWithoutTheAddress(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->method('send')->willThrowException(
            new TransportException('Expected code "250" but got "550", with message "550 <visitor@example.com>: unknown user".')
        );

        $log = $this->send($mailer, new EmailContent(['visitor@example.com'], ['site@example.com'], 'Contact', 'Hello'));

        self::assertCount(1, $log);
        self::assertSame('error', $log[0][0]);
        self::assertStringContainsString('unknown user', $log[0][1]);
        self::assertStringNotContainsString('visitor', $log[0][1]);
    }

    public function testAnInvalidAddressIsOneErrorInTheLogWithoutTheAddress(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::never())->method('send');

        $log = $this->send($mailer, new EmailContent(['visitor@exa_mple@com'], ['site@example.com'], 'Contact', 'Hello'));

        self::assertCount(1, $log);
        self::assertSame('error', $log[0][0]);
        self::assertStringNotContainsString('visitor', $log[0][1]);
    }

    public function testAnUploadedFileIsSentWithItsNameTypeAndContent(): void
    {
        $file = $this->upload('application.pdf', "%PDF-1.4\n\0\xff the file");
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->with(self::callback(static function (Email $email) use ($file): bool {
            // a mail may wait in a queue, and the upload is gone by then
            unlink($file->inputUri);
            $parts = unserialize(serialize($email))->getAttachments();
            self::assertCount(1, $parts);
            self::assertSame("%PDF-1.4\n\0\xff the file", $parts[0]->getBody());
            $headers = $parts[0]->getPreparedHeaders()->toString();
            self::assertStringContainsString('Content-Type: application/pdf', $headers);
            self::assertStringContainsString('filename=application.pdf', $headers);

            return true;
        }));
        $form = $this->form();

        $log = $this->send($mailer, $this->mailWith([$file]), [$file], $form);

        self::assertSame([], $log);
        self::assertTrue($form->isValid());
    }

    /**
     * @dataProvider lostFiles
     */
    public function testAFormWithAFileThatIsNotSentGetsAnError(string $case, string $reason): void
    {
        $file = $this->upload('application.pdf', 'the file');
        $mailer = $this->createMock(MailerInterface::class);
        if ($case === 'server') {
            $mailer->method('send')->willThrowException(new TransportException('Connection could not be established'));
        }
        $content = $case === 'recipient' ? new MissingValueException('recipient') : $this->mailWith($case === 'setting' ? [] : [$file]);
        $form = $this->form();

        $log = $this->send($mailer, $content, [$file], $form);

        self::assertCount(1, $log);
        self::assertSame('error', $log[0][0]);
        self::assertStringContainsString($reason, $log[0][1]);
        self::assertStringNotContainsString('application.pdf', $log[0][1]);
        self::assertFalse($form->isValid());
        self::assertSame('translated', $form->getErrors()[0]->getMessage());
    }

    public static function lostFiles(): array
    {
        return [
            'the mail server cannot be reached' => ['server', 'Connection could not be established'],
            'there is no recipient' => ['recipient', 'recipient'],
            'attachments are switched off' => ['setting', 'action_config.email.attachments.enabled'],
        ];
    }

    public function testAFormWithoutAFileGetsNoErrorWhenTheMailIsNotSent(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->method('send')->willThrowException(new TransportException('Connection could not be established'));
        $form = $this->form();

        $log = $this->send($mailer, $this->mailWith([]), [new BinaryFileValue()], $form);

        self::assertCount(1, $log);
        self::assertTrue($form->isValid());
    }

    public function testAnEventWithoutItsFormIsNoFault(): void
    {
        $file = $this->upload('application.pdf', 'the file');

        $log = $this->send($this->createMock(MailerInterface::class), $this->mailWith([]), [$file]);

        self::assertCount(1, $log);
    }

    private function upload(string $name, string $content): BinaryFileValue
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content);

        return new BinaryFileValue(['inputUri' => $path, 'fileName' => $name, 'fileSize' => strlen($content)]);
    }

    /**
     * @param \eZ\Publish\Core\FieldType\Value[] $files
     */
    private function mailWith(array $files): EmailContent
    {
        return new EmailContent(['one@example.com'], ['site@example.com'], 'Application', 'Hello', $files);
    }

    private function form(): FormInterface
    {
        return Forms::createFormFactory()->create()->submit([]);
    }

    /**
     * @param \Netgen\InformationCollection\API\Value\DataTransfer\EmailContent|\Exception $content
     * @param \eZ\Publish\Core\FieldType\Value[] $values
     *
     * @return array<int, array{string, string}> level and text of each line in the log
     */
    private function send(MailerInterface $mailer, $content, array $values = [], ?FormInterface $form = null): array
    {
        $factory = $this->createMock(EmailContentFactoryInterface::class);
        $content instanceof EmailContent
            ? $factory->method('build')->willReturn($content)
            : $factory->method('build')->willThrowException($content);

        $configResolver = $this->createMock(ConfigResolverInterface::class);
        $configResolver->method('getParameter')->willReturnCallback(static function (string $name): array {
            return $name === 'actions' ? ['default' => ['email']] : [];
        });

        $logger = new class() extends AbstractLogger {
            /** @var array<int, array{string, string}> */
            public $lines = [];

            public function log($level, $message, array $context = []): void
            {
                $this->lines[] = [(string) $level, (string) $message];
            }
        };

        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturn('translated');

        $fields = [];
        foreach ($values as $i => $value) {
            $fields[] = new FieldData([
                'fieldDefinition' => new FieldDefinition(['identifier' => 'file_' . $i]),
                'field' => new Field(),
                'value' => $value,
            ]);
        }

        $dispatcher = new EventDispatcher();
        $registry = new ActionRegistry(
            [new EmailAction(new SymfonyMailerBasedMailer($mailer), $factory, $translator)],
            new ConfigurationUtility($configResolver),
            $logger,
            $dispatcher
        );
        $dispatcher->addListener(Events::INFORMATION_COLLECTED, [$registry, 'act']);

        $dispatcher->dispatch(
            new InformationCollected(
                new InformationCollectionStruct(
                    $this->getMockForAbstractClass(Content::class),
                    $this->getMockForAbstractClass(Location::class),
                    new ContentType(['identifier' => 'contact_form']),
                    $fields
                ),
                [],
                $form === null ? [] : ['form' => $form]
            ),
            Events::INFORMATION_COLLECTED
        );

        return $logger->lines;
    }

    /**
     * @param \Symfony\Component\Mime\Address[] $addresses
     *
     * @return string[]
     */
    private static function addresses(array $addresses): array
    {
        return array_map(static function ($address): string {
            return $address->getAddress();
        }, $addresses);
    }
}
