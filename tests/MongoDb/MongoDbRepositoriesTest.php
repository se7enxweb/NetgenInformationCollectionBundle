<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\MongoDb;

use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;
use Ibexa\Core\Persistence\Legacy\SharedDatabase\ExponentialNames;
use Ibexa\DoctrineSchema\MongoDb\CollectionDefinitions;
use Ibexa\DoctrineSchema\MongoDb\Connection;
use Ibexa\DoctrineSchema\MongoDb\ConnectionSettings;
use Ibexa\DoctrineSchema\MongoDb\IdGenerator;
use Ibexa\DoctrineSchema\MongoDb\SchemaInstaller;
use Netgen\InformationCollection\Core\Persistence\Gateway\MongoDb;
use Netgen\InformationCollection\Core\Persistence\MongoDb\AttributeRepository;
use Netgen\InformationCollection\Core\Persistence\MongoDb\CollectionRepository;
use Netgen\InformationCollection\Core\Persistence\MongoDb\InformationCollections;
use Netgen\InformationCollection\Tests\Persistence\RepositoriesTest;

use function getenv;

/**
 * Expects from MongoDB what the tests on SQL expect. Needs a replica set at MONGODB_URL.
 */
final class MongoDbRepositoriesTest extends RepositoriesTest
{
    private Storage $storage;

    protected function setUp(): void
    {
        $connection = new Connection(ConnectionSettings::fromUrl((string) getenv('MONGODB_URL')));
        $connection->runOutsideTransaction(['dropDatabase' => 1]);
        $definitions = new CollectionDefinitions((new InformationCollections())->getCollections());
        self::assertSame([], (new SchemaInstaller($connection, $definitions))->install());
        $this->storage = new Storage($connection, $definitions, new IdGenerator($connection), new ExponentialNames());

        $this->collections = new CollectionRepository($this->storage);
        $this->attributes = new AttributeRepository($this->storage);
        $this->gateway = new MongoDb($this->storage);
    }

    /**
     * Exponential leaves the values out that a field does not have.
     */
    public function testRowOfExponentialWithoutAllValues(): void
    {
        $this->storage->insert(InformationCollections::ATTRIBUTES, ['informationcollection_id' => 5, 'data_text' => 'Text']);

        [$attribute] = $this->attributes->findByCollectionId(5);
        self::assertSame('Text', $attribute->getDataText());
        self::assertSame(0, $attribute->getContentClassAttributeId());
    }

    protected function insert(string $table, array $row): void
    {
        $this->storage->insert($table, $row);
    }
}
