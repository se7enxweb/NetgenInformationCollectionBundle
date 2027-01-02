<?php

namespace Netgen\Bundle\InformationCollectionBundle\Tests\Mailer;

use eZ\Publish\Core\FieldType\BinaryFile\Value as BinaryFileValue;
use eZ\Publish\Core\MVC\ConfigResolverInterface;
use eZ\Publish\Core\Repository\Values\ContentType\ContentType;
use Netgen\Bundle\EzFormsBundle\Form\DataWrapper;
use Netgen\Bundle\InformationCollectionBundle\Action\ActionInterface;
use Netgen\Bundle\InformationCollectionBundle\Action\ActionRegistry;
use Netgen\Bundle\InformationCollectionBundle\Action\EmailAction;
use Netgen\Bundle\InformationCollectionBundle\Event\InformationCollected;
use Netgen\Bundle\InformationCollectionBundle\Factory\EmailDataFactoryInterface;
use Netgen\Bundle\InformationCollectionBundle\Mailer\Mailer;
use Netgen\Bundle\InformationCollectionBundle\Value\EmailData;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * A form with an uploaded file, sent directly and through the queue on disk.
 */
class MailWithFileTest extends TestCase
{
    private const CONTENT = "%PDF-1.4\n\0\xff the file";

    /**
     * @var string
     */
    private $folder;

    /**
     * @var string
     */
    private $upload;

    /**
     * The mails that were sent: subject => attachments as [name, type, content].
     *
     * @var array
     */
    private $sent = array();

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/mails-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
        $this->upload = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($this->upload, self::CONTENT);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->folder . '/*'));
        rmdir($this->folder);
        if (is_file($this->upload)) {
            unlink($this->upload);
        }
    }

    public function testAMailThatIsSentDirectlyHasTheFile()
    {
        $mailer = new Mailer(new \Swift_Mailer($this->transport()));
        $mailer->createAndSendMessage($this->mail('Application', $this->upload));

        $this->assertSame(array('Application' => array($this->expectedFile())), $this->sent);
    }

    public function testAMailFromTheQueueHasTheFileAfterTheUploadIsGone()
    {
        $spool = new \Swift_FileSpool($this->folder);
        $mailer = $this->mailerWithQueue($spool);
        $mailer->createAndSendMessage($this->mail('Application', $this->upload));
        foreach (range(1, 9) as $i) {
            $mailer->createAndSendMessage($this->mail('Other ' . $i));
        }
        // PHP removes an upload when the request ends
        unlink($this->upload);

        $this->assertCount(10, glob($this->folder . '/*.message'));
        $this->assertSame(10, $spool->flushQueue($this->transport()));
        $this->assertSame(array(), glob($this->folder . '/*'));
        $this->assertCount(10, $this->sent);
        $this->assertSame(array($this->expectedFile()), $this->sent['Application']);
        $this->assertSame(array(), $this->sent['Other 9']);
    }

    /**
     * @dataProvider unreadableFiles
     */
    public function testAFileThatCannotBeReadNeverReachesTheQueue($kind)
    {
        $path = $kind === 'missing' ? $this->upload . '.gone' : $this->folder;
        $spool = new \Swift_FileSpool($this->folder);
        $mailer = $this->mailerWithQueue($spool);

        $factory = $this->createMock(EmailDataFactoryInterface::class);
        $factory->method('build')->willReturn($this->mail('Application', $path));
        $database = $this->createMock(ActionInterface::class);
        $database->expects($this->once())->method('act');
        $next = $this->createMock(ActionInterface::class);
        $next->expects($this->once())->method('act');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with($this->logicalAnd(
            $this->stringContains('the uploaded file cannot be read'),
            $this->logicalNot($this->stringContains('application.pdf')),
            $this->logicalNot($this->stringContains('visitor'))
        ));
        $configResolver = $this->createMock(ConfigResolverInterface::class);
        $configResolver->method('getParameter')->willReturn(array('default' => array('database', 'email', 'next')));

        $registry = new ActionRegistry($configResolver, $logger);
        $registry->addAction('database', $database, 300);
        $registry->addAction('email', new EmailAction($factory, $mailer), 200);
        $registry->addAction('next', $next, 100);
        $registry->act(new InformationCollected(new DataWrapper(null, new ContentType(array('identifier' => 'job')), null)));

        $this->assertSame(array(), glob($this->folder . '/*'));

        $mailer->createAndSendMessage($this->mail('Other'));
        $this->assertSame(1, $spool->flushQueue($this->transport()));
        $this->assertSame(array('Other' => array()), $this->sent);
    }

    public static function unreadableFiles()
    {
        return array('the file is missing' => array('missing'), 'the path is no file' => array('folder'));
    }

    private function mail($subject, $path = null)
    {
        $files = $path === null ? null : array(new BinaryFileValue(array(
            'inputUri' => $path,
            'fileName' => 'application.pdf',
            'mimeType' => 'application/pdf',
        )));

        return new EmailData('visitor@example.com', 'site@example.com', $subject, 'Hello', $files);
    }

    private function expectedFile()
    {
        return array('application.pdf', 'application/pdf', self::CONTENT);
    }

    private function mailerWithQueue(\Swift_Spool $spool)
    {
        return new Mailer(new \Swift_Mailer(new \Swift_SpoolTransport($spool)));
    }

    private function transport()
    {
        $transport = $this->createMock(\Swift_Transport::class);
        $transport->method('send')->willReturnCallback(function ($message) {
            // what a mail server would get
            $message->toString();
            $files = array();
            foreach ($message->getChildren() as $child) {
                if ($child instanceof \Swift_Mime_Attachment) {
                    $files[] = array($child->getFilename(), $child->getContentType(), $child->getBody());
                }
            }
            $this->sent[$message->getSubject()] = $files;

            return 1;
        });

        return $transport;
    }
}
