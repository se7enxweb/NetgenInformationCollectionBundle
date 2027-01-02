<?php

namespace Netgen\Bundle\InformationCollectionBundle\Tests\Exception;

use Netgen\Bundle\InformationCollectionBundle\Exception\ActionFailedException;
use PHPUnit\Framework\TestCase;

class ActionFailedExceptionTest extends TestCase
{
    public function testException()
    {
        $this->expectException(\Netgen\Bundle\InformationCollectionBundle\Exception\ActionFailedException::class);
        $this->expectExceptionMessage('InformationCollection action test failed with reason some reason');
        throw new ActionFailedException('test', 'some reason');
    }
}
