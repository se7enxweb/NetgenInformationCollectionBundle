<?php

declare(strict_types=1);

namespace Netgen\Bundle\InformationCollectionBundle\Installer;

use Doctrine\DBAL\Connection;
use Ibexa\Contracts\DoctrineSchema\Event\SchemaBuilderEvent;
use Ibexa\Contracts\DoctrineSchema\SchemaBuilderEvents;
use Ibexa\Contracts\DoctrineSchema\SchemaImporterInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Adds the tables of the bundle the database does not have yet to the schema every installation creates.
 *
 * The installer drops every table of that schema before it creates it. A table that exists holds what visitors sent in
 * forms, so it must not be part of it. If the database does not answer, the installation stops.
 */
final class BuildSchemaListener implements EventSubscriberInterface
{
    private Connection $connection;

    private SchemaImporterInterface $schemaImporter;

    private string $schemaPath;

    public function __construct(Connection $connection, SchemaImporterInterface $schemaImporter, string $schemaPath)
    {
        $this->connection = $connection;
        $this->schemaImporter = $schemaImporter;
        $this->schemaPath = $schemaPath;
    }

    public static function getSubscribedEvents(): array
    {
        // After the listeners of a project, which may add the tables on their own
        return [SchemaBuilderEvents::BUILD_SCHEMA => ['onBuildSchema', -100]];
    }

    public function onBuildSchema(SchemaBuilderEvent $event): void
    {
        $missingTables = [];
        foreach (Yaml::parseFile($this->schemaPath)['tables'] as $name => $definition) {
            if (!$event->getSchema()->hasTable($name) && !TableCheck::exists($this->connection, $name)) {
                $missingTables[$name] = $definition;
            }
        }

        if ($missingTables !== []) {
            $this->schemaImporter->importFromSource(Yaml::dump(['tables' => $missingTables]), $event->getSchema());
        }
    }
}
