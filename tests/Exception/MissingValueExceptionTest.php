<?php

namespace Netgen\Bundle\InformationCollectionBundle\Tests\Exception;

use Netgen\Bundle\InformationCollectionBundle\Exception\MissingValueException;
use PHPUnit\Framework\TestCase;

class MissingValueExceptionTest extends TestCase
{
    public function testException()
    {
        $this->expectException(\Netgen\Bundle\InformationCollectionBundle\Exception\MissingValueException::class);
        $this->expectExceptionMessage('There is no value for field my_field specified.');
        throw new MissingValueException('my_field');
    }
}
