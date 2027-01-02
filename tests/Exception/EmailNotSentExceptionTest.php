<?php

namespace Netgen\Bundle\InformationCollectionBundle\Tests\Exception;

use Netgen\Bundle\InformationCollectionBundle\Exception\EmailNotSentException;
use PHPUnit\Framework\TestCase;

class EmailNotSentExceptionTest extends TestCase
{
    public function testException()
    {
        $this->expectException(\Netgen\Bundle\InformationCollectionBundle\Exception\EmailNotSentException::class);
        $this->expectExceptionMessage('Error occurred while trying to send email: test@example.com failed with error invalid email');
        throw new EmailNotSentException('test@example.com', 'invalid email');
    }
}
