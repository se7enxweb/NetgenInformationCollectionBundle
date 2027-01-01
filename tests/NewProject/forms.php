<?php

/**
 * Works with the tables for collected information of an installed project, and ends with an error if something is wrong.
 *
 * Usage, in the project:
 *   php forms.php kernel-tables   creates the tables with the statements of the Exponential kernel, in an empty database
 *   php forms.php exponential     stores a form the way Exponential does
 *   php forms.php store           stores a form with the classes of the bundle
 *   php forms.php check <number>  each table exists once, and this many forms with their answers are in them
 */

declare(strict_types=1);

use Netgen\InformationCollection\Doctrine\Entity\EzInfoCollection;
use Netgen\InformationCollection\Doctrine\Entity\EzInfoCollectionAttribute;
use Symfony\Component\Dotenv\Dotenv;

// Four bytes in UTF-8, which a table with the wrong character set refuses
const ANSWER = 'Answer 𝄞';

$project = getcwd();
require $project . '/vendor/autoload.php';
(new Dotenv())->bootEnv($project . '/.env');

$kernel = new App\Kernel($_SERVER['APP_ENV'], false);
$kernel->boot();
// The kernel of Exponential replaces it and hides what went wrong
set_exception_handler(static function (Throwable $exception): void {
    fail(get_class($exception) . ': ' . $exception->getMessage());
});
$doctrine = $kernel->getContainer()->get('doctrine');
$connection = $doctrine->getConnection();
$driver = explode('_', str_replace('pdo_', '', $connection->getParams()['driver'] ?? ''))[0];

switch ($argv[1] ?? '') {
    case 'kernel-tables':
        createKernelTables($connection, $project, $driver);
        break;
    case 'exponential':
        storeAsExponential($connection, $driver);
        break;
    case 'store':
        store($doctrine);
        break;
    case 'check':
        check($connection, $driver, (int) $argv[2]);
        break;
    default:
        fail('unknown step');
}
echo 'PASS ', implode(' ', array_slice($argv, 1)), PHP_EOL;

function fail(string $message): void
{
    echo 'FAIL ', $message, PHP_EOL;
    exit(1);
}

function createKernelTables($connection, string $project, string $driver): void
{
    $files = [
        'mysql' => 'kernel/sql/mysql/kernel_schema.sql',
        'pgsql' => 'kernel/sql/postgresql/kernel_schema.sql',
        'sqlite' => 'kernel/sql/sqlite/schema.sql',
    ];
    $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents($project . '/ezpublish_legacy/' . $files[$driver]));
    $count = 0;
    foreach (preg_split('/;\s*$/m', $sql) as $statement) {
        if (preg_match('/^\s*(CREATE|ALTER)\b[^(]*\bezinfocollection/i', $statement) === 1) {
            $connection->executeStatement($statement);
            ++$count;
        }
    }
    echo $count, ' statements of the kernel', PHP_EOL;
    $count >= 2 || fail('the tables are not in the file of the kernel');
}

function storeAsExponential($connection, string $driver): void
{
    $connection->executeStatement('INSERT INTO ezinfocollection (contentobject_id, created, creator_id, modified, user_identifier) VALUES (1, 1, 14, 1, \'admin\')');
    // As eZPostgreSQLDB::lastSerialID() does
    $id = $connection->fetchOne([
        'mysql' => 'SELECT LAST_INSERT_ID()',
        'pgsql' => "SELECT currval('ezinfocollection_id_seq')",
        'sqlite' => 'SELECT last_insert_rowid()',
    ][$driver]);
    $newest = $connection->fetchOne('SELECT MAX(id) FROM ezinfocollection');
    (int) $id === (int) $newest || fail("the number of the new form is {$newest}, Exponential gets {$id}");
    $connection->executeStatement(
        'INSERT INTO ezinfocollection_attribute (informationcollection_id, contentobject_id, contentclass_attribute_id, contentobject_attribute_id, data_text, data_int, data_float) VALUES (?, 1, 4, 1, ?, 0, 1.5)',
        [(int) $id, ANSWER]
    );
}

function store($doctrine): void
{
    $manager = $doctrine->getManagerForClass(EzInfoCollection::class);
    $collections = $manager->getRepository(EzInfoCollection::class);
    $answers = $manager->getRepository(EzInfoCollectionAttribute::class);

    $collection = $collections->getInstance();
    $collection->setContentObjectId(1);
    $collection->setCreatorId(14);
    $collection->setUserIdentifier('admin');
    $collection->setCreated(time());
    $collection->setModified(time());
    $collections->save($collection);

    $answer = $answers->getInstance();
    $answer->setInformationCollectionId($collection->getId());
    $answer->setContentObjectId(1);
    $answer->setContentClassAttributeId(4);
    $answer->setContentObjectAttributeId(1);
    $answer->setDataText(ANSWER);
    $answer->setDataInt(0);
    $answer->setDataFloat(1.5);
    $answers->save($answer);
}

function check($connection, string $driver, int $expectedForms): void
{
    $tables = $connection->fetchFirstColumn([
        'mysql' => "SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND LOWER(table_name) LIKE 'ezinfocollection%' ORDER BY 1",
        'pgsql' => "SELECT table_name FROM information_schema.tables WHERE table_name LIKE 'ezinfocollection%' ORDER BY 1",
        'sqlite' => "SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE 'ezinfocollection%' ORDER BY 1",
    ][$driver]);
    $tables === ['ezinfocollection', 'ezinfocollection_attribute'] || fail('tables: ' . implode(', ', $tables));

    $texts = $connection->fetchFirstColumn(
        'SELECT a.data_text FROM ezinfocollection c INNER JOIN ezinfocollection_attribute a ON a.informationcollection_id = c.id'
    );
    $forms = (int) $connection->fetchOne('SELECT COUNT(*) FROM ezinfocollection');
    $forms === $expectedForms && count($texts) === $expectedForms
        || fail("{$forms} forms with " . count($texts) . " answers, expected {$expectedForms}");
    array_unique($texts) === ($expectedForms === 0 ? [] : [ANSWER]) || fail('the answers are not as they were stored');
}
