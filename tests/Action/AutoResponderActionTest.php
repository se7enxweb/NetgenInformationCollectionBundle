<?php

namespace Netgen\Bundle\InformationCollectionBundle\Tests\Action;

use Netgen\Bundle\EzFormsBundle\Form\DataWrapper;
use Netgen\Bundle\EzFormsBundle\Form\Payload\InformationCollectionStruct;
use Netgen\Bundle\InformationCollectionBundle\Action\AutoResponderAction;
use Netgen\Bundle\InformationCollectionBundle\Event\InformationCollected;
use Netgen\Bundle\InformationCollectionBundle\Exception\EmailNotSentException;
use Netgen\Bundle\InformationCollectionBundle\Factory\AutoResponderDataFactory;
use Netgen\Bundle\InformationCollectionBundle\Mailer\MailerInterface;
use Netgen\Bundle\InformationCollectionBundle\Value\EmailData;
use PHPUnit\Framework\TestCase;

class AutoResponderActionTest extends TestCase
{
    /**
     * @var \Netgen\Bundle\InformationCollectionBundle\Action\AutoResponderAction
     */
    protected $action;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    protected $factory;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    protected $mailer;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    protected $emailData;

    public function setUp(): void
    {
        $this->factory = $this->getMockBuilder(AutoResponderDataFactory::class)
            ->disableOriginalConstructor()
            ->setMethods(array('build'))
            ->getMock();

        $this->mailer = $this->getMockBuilder(MailerInterface::class)
            ->disableOriginalConstructor()
            ->setMethods(array('createAndSendMessage'))
            ->getMock();

        $this->emailData = $this->getMockBuilder(EmailData::class)
            ->disableOriginalConstructor()
            ->setMethods(array('getSubject', 'getRecipient', 'getSender', 'getBody'))
            ->getMock();

        $this->action = new AutoResponderAction($this->factory, $this->mailer);
        parent::setUp();
    }

    public function testAct()
    {
        $informationCollectionStruct = new InformationCollectionStruct();
        $dataWrapper = new DataWrapper($informationCollectionStruct, null, null);
        $event = new InformationCollected($dataWrapper);

        $this->factory->expects($this->once())
            ->method('build')
            ->with($event)
            ->willReturn($this->emailData);

        $this->mailer->expects($this->once())
            ->method('createAndSendMessage')
            ->with($this->emailData);

        $this->action->act($event);
    }

    public function testActWithException()
    {
        $this->expectException(\Netgen\Bundle\InformationCollectionBundle\Exception\ActionFailedException::class);
        $this->expectExceptionMessage('Error occurred while trying to send email: test@example.com failed with error invalid email address');
        $informationCollectionStruct = new InformationCollectionStruct();
        $dataWrapper = new DataWrapper($informationCollectionStruct, null, null);
        $event = new InformationCollected($dataWrapper);

        $this->factory->expects($this->once())
            ->method('build')
            ->with($event)
            ->willReturn($this->emailData);

        $exception = new EmailNotSentException('test@example.com', 'invalid email address');

        $this->mailer->expects($this->once())
            ->method('createAndSendMessage')
            ->with($this->emailData)
            ->willThrowException($exception);

        $this->action->act($event);
    }
}
