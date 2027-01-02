<?php

namespace Netgen\Bundle\InformationCollectionBundle\Tests\Event;

use eZ\Publish\Core\Repository\Values\Content\Content;
use Netgen\Bundle\EzFormsBundle\Form\DataWrapper;
use Netgen\Bundle\InformationCollectionBundle\Event\InformationCollected;
use PHPUnit\Framework\TestCase;

class InformationCollectedTest extends TestCase
{
    /**
     * @var InformationCollected
     */
    protected $event;

    /**
     * @var Content
     */
    protected $additionalContent;

    public function setUp(): void
    {
        $data = new DataWrapper('payload', 'definition', 'target');
        $this->additionalContent = new Content(array('internalFields' => array()));
        $this->event = new InformationCollected($data, $this->additionalContent);

        parent::setUp();
    }

    public function testGetters()
    {
        $this->assertEquals('payload', $this->event->getInformationCollectionStruct());
        $this->assertEquals('definition', $this->event->getContentType());
        $this->assertEquals('target', $this->event->getLocation());
        $this->assertSame($this->additionalContent, $this->event->getAdditionalContent());
    }
}
