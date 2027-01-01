<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Installer;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Ibexa\Contracts\DoctrineSchema\SchemaBuilderEvents;
use Ibexa\DoctrineSchema\Builder\SchemaBuilder;
use Ibexa\DoctrineSchema\Importer\SchemaImporter;
use Netgen\Bundle\InformationCollectionBundle\Command\CreateTablesCommand;
use Netgen\Bundle\InformationCollectionBundle\Installer\BuildSchemaListener;
use Netgen\Bundle\InformationCollectionBundle\Installer\TableCheck;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * @coversNothing
 */
final class TablesTest extends TestCase
{
    private const SCHEMA = __DIR__ . '/../../bundle/Resources/schema/schema.yaml';

    private const COLLECTIONS = 'ezinfocollection';

    private const ANSWERS = 'ezinfocollection_attribute';

    /** @var Connection */
    private $connection;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
    }

    public function testFirstInstallationCreatesTheTables(): void
    {
        $this->install();

        self::assertTrue(TableCheck::exists($this->connection, self::COLLECTIONS));
        self::assertTrue(TableCheck::exists($this->connection, self::ANSWERS));
    }

    public function testSecondInstallationKeepsTheForms(): void
    {
        $this->install();
        $this->connection->executeStatement('INSERT INTO ezinfocollection (contentobject_id) VALUES (42)');

        self::assertSame([], $this->buildSchema()->getTables());
        $this->install();

        self::assertSame(42, (int) $this->connection->fetchOne('SELECT contentobject_id FROM ezinfocollection'));
    }

    public function testOnlyTheMissingTableIsAdded(): void
    {
        $this->connection->executeStatement('CREATE TABLE ezinfocollection (id INTEGER NOT NULL)');

        $schema = $this->buildSchema();

        self::assertFalse($schema->hasTable(self::COLLECTIONS));
        self::assertTrue($schema->hasTable(self::ANSWERS));
    }

    public function testTablesAProjectHidesAreSeen(): void
    {
        $this->install();
        $this->connection->getConfiguration()->setSchemaAssetsFilter(static function (): bool { return false; });

        self::assertSame([], $this->buildSchema()->getTables());
    }

    public function testTablesAProjectAddsOnItsOwnAreNotAddedTwice(): void
    {
        $schema = $this->buildSchema(static function ($event): void {
            $event->getSchemaBuilder()->importSchemaFromFile(self::SCHEMA);
        });

        self::assertCount(2, $schema->getTables());
    }

    /**
     * @dataProvider provideTheInstallationStopsWithoutAnAnswerCases
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideTheInstallationStopsWithoutAnAnswerCases')]
    public function testTheInstallationStopsWithoutAnAnswer(bool $isPostgreSql): void
    {
        $platform = $isPostgreSql ? new PostgreSQLPlatform() : $this->connection->getDatabasePlatform();
        $connection = $this->createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($platform);
        $connection->method('fetchOne')->willThrowException(new RuntimeException('no answer'));
        $this->connection = $connection;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no answer');
        $this->buildSchema();
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function provideTheInstallationStopsWithoutAnAnswerCases(): iterable
    {
        return ['PostgreSQL' => [true], 'other databases' => [false]];
    }

    public function testCommandCreatesTheMissingTablesOnly(): void
    {
        $this->connection->executeStatement('CREATE TABLE ezinfocollection (id INTEGER NOT NULL, note TEXT)');
        $this->connection->executeStatement("INSERT INTO ezinfocollection VALUES (1, 'kept')");

        $dump = $this->runCommand(['--dump-sql' => true]);
        self::assertStringContainsString('CREATE TABLE ezinfocollection_attribute (', $dump);
        self::assertStringNotContainsString('DROP', $dump);
        self::assertFalse(TableCheck::exists($this->connection, self::ANSWERS));

        self::assertStringContainsString('ezinfocollection_attribute created', $this->runCommand());
        self::assertTrue(TableCheck::exists($this->connection, self::ANSWERS));

        $output = $this->runCommand();
        self::assertStringContainsString('ezinfocollection exists, nothing changed', $output);
        self::assertStringContainsString('ezinfocollection_attribute exists, nothing changed', $output);
        self::assertSame('kept', $this->connection->fetchOne('SELECT note FROM ezinfocollection'));
    }

    /**
     * As the installer: every table of the schema the database has is dropped, then the schema is created.
     */
    private function install(): void
    {
        $schema = $this->buildSchema();
        foreach ($schema->getTables() as $table) {
            $this->connection->executeStatement('DROP TABLE IF EXISTS ' . $table->getName());
        }
        foreach ($schema->toSql($this->connection->getDatabasePlatform()) as $statement) {
            $this->connection->executeStatement($statement);
        }
    }

    private function buildSchema(?callable $projectListener = null): Schema
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new BuildSchemaListener($this->connection, new SchemaImporter(), self::SCHEMA));
        if ($projectListener !== null) {
            $dispatcher->addListener(SchemaBuilderEvents::BUILD_SCHEMA, $projectListener);
        }

        return (new SchemaBuilder($dispatcher, new SchemaImporter()))->buildSchema();
    }

    /**
     * @param array<string, bool> $input
     */
    private function runCommand(array $input = []): string
    {
        $tester = new CommandTester(new CreateTablesCommand($this->connection, new SchemaImporter(), self::SCHEMA));
        self::assertSame(0, $tester->execute($input));

        return $tester->getDisplay();
    }
}
