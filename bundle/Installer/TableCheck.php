<?php

declare(strict_types=1);

namespace Netgen\Bundle\InformationCollectionBundle\Installer;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\DBAL\Platforms\PostgreSqlPlatform;

/**
 * Asks the database whether it has a table. The schema manager of Doctrine would not see a table that the schema filter
 * of the project hides.
 *
 * A table is only missing if the database says so. Every other failure is thrown, so that nobody takes it for "missing".
 */
final class TableCheck
{
    public static function exists(Connection $connection, string $table): bool
    {
        // After a failed statement PostgreSQL gives up the open transaction, which may be one of the caller
        if ($connection->getDatabasePlatform() instanceof PostgreSqlPlatform) {
            return $connection->fetchOne('SELECT to_regclass(?)', [$table]) !== null;
        }

        try {
            $connection->fetchOne('SELECT COUNT(*) FROM ' . $table . ' WHERE 1 = 0');
        } catch (TableNotFoundException $exception) {
            return false;
        }

        return true;
    }
}
