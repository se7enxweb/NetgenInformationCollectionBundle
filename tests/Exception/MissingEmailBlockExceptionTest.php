<?php

namespace Netgen\Bundle\InformationCollectionBundle\Tests\Exception;

use Netgen\Bundle\InformationCollectionBundle\Exception\MissingEmailBlockException;
use PHPUnit\Framework\TestCase;

class MissingEmailBlockExceptionTest extends TestCase
{
    public function testExceptionWithNoBlocks()
    {
        $this->expectException(\Netgen\Bundle\InformationCollectionBundle\Exception\MissingEmailBlockException::class);
        $this->expectExceptionMessage('Missing email block in AcmeBundle::email.html.twig template, currently there is none available.');
        throw new MissingEmailBlockException('AcmeBundle::email.html.twig', array());
    }

    public function testExceptionWithSingleBlock()
    {
        $this->expectException(\Netgen\Bundle\InformationCollectionBundle\Exception\MissingEmailBlockException::class);
        $this->expectExceptionMessage('Missing email block in AcmeBundle::email.html.twig template, currently there is email available.');
        throw new MissingEmailBlockException('AcmeBundle::email.html.twig', array('email'));
    }

    public function testExceptionWithMultipleBlocks()
    {
        $this->expectException(\Netgen\Bundle\InformationCollectionBundle\Exception\MissingEmailBlockException::class);
        $this->expectExceptionMessage('Missing email block in AcmeBundle::email.html.twig template, currently there are recipient, email available.');
        throw new MissingEmailBlockException('AcmeBundle::email.html.twig', array('recipient', 'email'));
    }
}
