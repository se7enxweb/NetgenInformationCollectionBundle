<?php

declare(strict_types=1);

namespace Netgen\Bundle\InformationCollectionBundle\Command;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\SchemaConfig;
use Ibexa\Contracts\DoctrineSchema\SchemaImporterInterface;
use Netgen\Bundle\InformationCollectionBundle\Installer\TableCheck;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

use function sprintf;

/**
 * For projects that are installed already. A table that exists is never changed.
 */
final class CreateTablesCommand extends Command
{
    private Connection $connection;

    private SchemaImporterInterface $schemaImporter;

    private string $schemaPath;

    /** @var array<string, mixed> */
    private array $tableOptions;

    /**
     * @param array<string, mixed> $tableOptions the ones of the installer, such as the character set on MySQL
     */
    public function __construct(
        Connection $connection,
        SchemaImporterInterface $schemaImporter,
        string $schemaPath,
        array $tableOptions = []
    ) {
        $this->connection = $connection;
        $this->schemaImporter = $schemaImporter;
        $this->schemaPath = $schemaPath;
        $this->tableOptions = $tableOptions;

        // Parent constructor call is mandatory for commands registered as services
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Creates the tables for collected information the database does not have yet')
            ->addOption('dump-sql', null, InputOption::VALUE_NONE, 'Shows the statements and changes nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $isDumpOnly = $input->getOption('dump-sql') === true;

        $config = new SchemaConfig();
        $config->setDefaultTableOptions($this->tableOptions);
        $schema = $this->schemaImporter->importFromFile($this->schemaPath, new Schema([], [], $config));

        foreach ($schema->getTables() as $table) {
            $name = $table->getName();
            if (TableCheck::exists($this->connection, $name)) {
                $output->writeln(sprintf('<comment>%s exists, nothing changed</comment>', $name));

                continue;
            }

            foreach ($this->connection->getDatabasePlatform()->getCreateTableSQL($table) as $statement) {
                if ($isDumpOnly) {
                    $output->writeln($statement . ';');

                    continue;
                }

                $this->connection->executeStatement($statement);
            }

            if (!$isDumpOnly) {
                $output->writeln(sprintf('<info>%s created</info>', $name));
            }
        }

        return 0;
    }
}
