<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Installer;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Ibexa\Contracts\DoctrineMigrations\Migrations\IbexaMigrationTag;
use Ibexa\DoctrineSchema\Builder\SchemaBuilder;
use Ibexa\DoctrineSchema\Importer\SchemaImporter;
use Netgen\Bundle\InformationCollectionBundle\Installer\BuildSchemaListener;
use Netgen\Bundle\InformationCollectionBundle\Migration\CreateInformationCollectionTablesMigration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\EventDispatcher\EventDispatcher;

use function array_keys;
use function array_map;
use function implode;
use function sort;
use function str_contains;

final class CreateInformationCollectionTablesMigrationTest extends TestCase
{
    private const TABLES = ['ezinfocollection', 'ezinfocollection_attribute'];

    public function testCreatesTheTablesOfTheSchemaFile(): void
    {
        $connection = $this->connect(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ($this->getStatements($connection) as $sql) {
            $connection->executeStatement($sql);
        }

        $schemaManager = $connection->createSchemaManager();
        $created = array_map(
            static fn (Table $table): string => $table->getObjectName()->toString(),
            $schemaManager->introspectSchema()->getTables(),
        );
        sort($created);

        self::assertSame(self::TABLES, $created);

        foreach ((new SchemaImporter())->importFromFile(self::getSchemaPath())->getTables() as $table) {
            $name = $table->getObjectName()->toString();
            $columns = static fn (Table $table): array => array_map(
                static fn (Column $column): string => $column->getObjectName()->getIdentifier()->getValue(),
                $table->getColumns(),
            );

            self::assertSame($columns($table), $columns($schemaManager->introspectTableByUnquotedName($name)));
        }
    }

    public function testLeavesExistingTablesAlone(): void
    {
        $connection = $this->connect(['driver' => 'pdo_sqlite', 'memory' => true]);
        foreach (self::TABLES as $table) {
            $connection->executeStatement('CREATE TABLE ' . $table . ' (id INTEGER NOT NULL)');
        }

        self::assertSame(
            [],
            $this->getStatements($connection),
        );
    }

    public function testCreatesOnlyTheMissingTable(): void
    {
        $connection = $this->connect(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE ezinfocollection (id INTEGER NOT NULL)');

        $statements = $this->getStatements($connection);

        self::assertStringStartsWith('CREATE TABLE ezinfocollection_attribute (', $statements[0]);
        self::assertStringNotContainsString('CREATE TABLE ezinfocollection (', implode(";\n", $statements));
    }

    /**
     * The project may hide the tables from Doctrine. Creating them once more would stop every run of the migrations.
     */
    public function testLeavesTablesAloneThatTheProjectHides(): void
    {
        $connection = $this->connect(['driver' => 'pdo_sqlite', 'memory' => true]);
        foreach (self::TABLES as $table) {
            $connection->executeStatement('CREATE TABLE ' . $table . ' (id INTEGER NOT NULL)');
        }
        $connection->getConfiguration()->setSchemaAssetsFilter(static fn (): bool => false);

        self::assertSame([], $this->getStatements($connection));
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[DataProvider('provideEveryDatabaseGetsItsOwnStatementsCases')]
    public function testEveryDatabaseGetsItsOwnStatements(array $parameters, string $expected): void
    {
        $sql = implode(";\n", $this->getStatements($this->connectWithoutServer($parameters)));

        foreach (self::TABLES as $table) {
            self::assertStringContainsString('CREATE TABLE ' . $table . ' (', $sql);
        }

        self::assertStringContainsString($expected, $sql);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function provideEveryDatabaseGetsItsOwnStatementsCases(): iterable
    {
        yield 'MySQL' => [['driver' => 'pdo_mysql', 'serverVersion' => '8.4.0'], 'ezinfocollection_co_id_created'];

        yield 'MariaDB' => [['driver' => 'pdo_mysql', 'serverVersion' => '11.4.2-MariaDB'], 'ezinfocollection_co_id_created'];

        yield 'PostgreSQL' => [['driver' => 'pdo_pgsql', 'serverVersion' => '16.0'], 'GENERATED BY DEFAULT AS IDENTITY'];
    }

    /**
     * Exponential keeps a full-text table on SQLite. Its columns have no type, so the whole schema cannot be read.
     */
    public function testWorksNextToFullTextTables(): void
    {
        $connection = $this->connect(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE VIRTUAL TABLE full_text USING fts5(search_text)');

        foreach ($this->getStatements($connection) as $sql) {
            $connection->executeStatement($sql);
        }

        self::assertTrue($connection->createSchemaManager()->tablesExist(self::TABLES));
    }

    public function testInstallerFindsTheMigration(): void
    {
        $container = new ContainerBuilder();
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../bundle/Resources/config'));
        $loader->load('installer.yml');

        self::assertSame(
            [CreateInformationCollectionTablesMigration::class],
            array_keys($container->findTaggedServiceIds(IbexaMigrationTag::TAG)),
        );
    }

    /**
     * @return string[]
     */
    private function getStatements(Connection $connection): array
    {
        $eventDispatcher = new EventDispatcher();
        $eventDispatcher->addSubscriber(new BuildSchemaListener(self::getSchemaPath()));

        $migration = new CreateInformationCollectionTablesMigration(
            $connection,
            new NullLogger(),
            new SchemaBuilder($eventDispatcher, new SchemaImporter()),
        );

        // Doctrine reads the whole database when this schema is used, which must not happen
        $schema = $this->createMock(Schema::class);
        $schema->expects(self::never())->method(self::anything());

        $migration->up($schema);

        return array_map(static fn ($query): string => $query->getStatement(), $migration->getSql());
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function connect(array $parameters): Connection
    {
        return DriverManager::getConnection($parameters);
    }

    /**
     * A connection that knows its database and finds no tables, without a server.
     *
     * @param array<string, mixed> $parameters
     */
    private function connectWithoutServer(array $parameters): Connection
    {
        $connection = self::createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($this->connect($parameters)->getDatabasePlatform());
        $connection->method('createSchemaManager')->willReturn(self::createStub(AbstractSchemaManager::class));
        $noTable = self::createStub(TableNotFoundException::class);
        $connection->method('fetchOne')->willReturnCallback(
            static fn (string $sql) => str_contains($sql, 'to_regclass') ? null : throw $noTable,
        );

        return $connection;
    }

    private static function getSchemaPath(): string
    {
        return __DIR__ . '/../../bundle/Resources/schema/schema.yaml';
    }
}
