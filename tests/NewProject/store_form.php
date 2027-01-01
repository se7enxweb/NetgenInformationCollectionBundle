<?php

/**
 * Stores a form with one answer, and looks whether it can be read.
 *
 * Usage, in the project: php store_form.php
 */

declare(strict_types=1);

use Netgen\InformationCollection\Doctrine\Entity\EzInfoCollection;
use Netgen\InformationCollection\Doctrine\Entity\EzInfoCollectionAttribute;
use Symfony\Component\Dotenv\Dotenv;

$project = getcwd();
require $project . '/vendor/autoload.php';
(new Dotenv())->bootEnv($project . '/.env');

$kernel = new App\Kernel($_SERVER['APP_ENV'], false);
$kernel->boot();
// The kernel of Exponential replaces it and hides what went wrong
set_exception_handler(static function (Throwable $exception): never {
    echo 'FAIL ', $exception::class, ': ', $exception->getMessage(), PHP_EOL;
    exit(1);
});
$container = $kernel->getContainer();
$manager = $container->get('doctrine')->getManagerForClass(EzInfoCollection::class);
$collections = $manager->getRepository(EzInfoCollection::class);
$answers = $manager->getRepository(EzInfoCollectionAttribute::class);

$ids = [];
foreach ([1, 2] as $number) {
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
    $answer->setDataText('Answer ' . $number);
    $answer->setDataInt(0);
    $answer->setDataFloat(1.5);
    $answers->save($answer);
    $ids[] = $collection->getId();
}

$manager->clear();
$loaded = $answers->findByCollectionId($ids[1]);
$isRight = $ids[0] !== $ids[1] && count($loaded) === 1
    && $loaded[0]->getDataText() === 'Answer 2' && $loaded[0]->getDataFloat() === 1.5;
echo $isRight ? 'PASS' : 'FAIL', ' the forms are stored and read: ', implode(', ', $ids), PHP_EOL;
exit($isRight ? 0 : 1);
