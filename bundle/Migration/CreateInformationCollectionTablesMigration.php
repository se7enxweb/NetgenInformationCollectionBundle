<?php

declare(strict_types=1);

namespace Netgen\Bundle\InformationCollectionBundle\Migration;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Ibexa\Contracts\DoctrineMigrations\Migrations\IbexaMigrationInterface;
use Ibexa\Contracts\DoctrineSchema\Builder\SchemaBuilderInterface;
use Netgen\Bundle\InformationCollectionBundle\Installer\TableCheck;
use Psr\Log\LoggerInterface;

use function in_array;

/**
 * Creates the tables of this bundle where they are missing.
 *
 * A new site is installed from the migrations of the packages. The schema event, which describes the same
 * tables, is only used to compare a database with its schema.
 */
final class CreateInformationCollectionTablesMigration extends AbstractMigration implements IbexaMigrationInterface
{
    private const TABLES = ['ezinfocollection', 'ezinfocollection_attribute'];

    public function __construct(
        Connection $connection,
        LoggerInterface $logger,
        private readonly SchemaBuilderInterface $schemaBuilder,
    ) {
        parent::__construct($connection, $logger);
    }

    public static function getTargetVersion(): string
    {
        return '6.0.0';
    }

    public static function getCreationDate(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-31 00:00:00');
    }

    public function getDescription(): string
    {
        return 'Creates the tables of the information collection bundle';
    }

    /**
     * MySQL and MariaDB commit by themselves when a table is created.
     */
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        // Only these two tables are looked up: reading the whole schema fails on SQLite where Exponential keeps full-text
        // tables
        foreach ($this->schemaBuilder->buildSchema()->getTables() as $table) {
            $tableName = $table->getObjectName()->toString();

            // Exponential uses the same tables, so each one that exists stays as it is
            if (!in_array($tableName, self::TABLES, true) || TableCheck::exists($this->connection, $tableName)) {
                continue;
            }

            foreach ($this->platform->getCreateTableSQL($table) as $sql) {
                $this->addSql($sql);
            }
        }
    }

    /**
     * The tables may be older than this migration and hold data, so they stay.
     */
    public function down(Schema $schema): void {}
}
