<?php

// Used by .github/workflows/tests.yml: project.php <composer.json of a project> <folder of the bundle>
// Puts the bundle and the libraries of its tests into the project. The security settings stay as they are.

list(, $file, $folder) = $argv;

$project = json_decode(file_get_contents($file), true);
$bundle = json_decode(file_get_contents($folder . '/composer.json'), true);
$name = $bundle['name'];

unset($project['scripts'], $project['autoload']);
$project['repositories'] = array_merge(
    [['type' => 'path', 'url' => $folder, 'options' => ['symlink' => true, 'versions' => [$name => '1.9.99']]]],
    isset($project['repositories']) ? array_values($project['repositories']) : []
);
$project['require'][$name] = '1.9.99';
$project['require-dev'] = array_intersect_key($bundle['require-dev'], [
    'phpunit/phpunit' => true,
    'matthiasnoback/symfony-config-test' => true,
    'matthiasnoback/symfony-dependency-injection-test' => true,
]);
$project['autoload-dev'] = ['psr-4' => [
    'Netgen\\Bundle\\InformationCollectionBundle\\Tests\\' => $folder . '/tests/',
]];

file_put_contents($file, json_encode($project, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
