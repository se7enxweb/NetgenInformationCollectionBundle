<?php

/**
 * Renders the path of the administration and runs the collector of the profiler without a deprecated call.
 *
 *   php tests/Pages/check_request_values.php <vendor/autoload.php of an installation>
 */

declare(strict_types=1);

use Netgen\Bundle\InformationCollectionBundle\DataCollector\InformationCollectionCollector;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

require $argv[1];

$failures = 0;
$deprecations = [];
set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
    $deprecations[] = $message;

    return true;
}, E_DEPRECATED | E_USER_DEPRECATED);

function check(string $step, bool $passed, string $detail = ''): void
{
    global $failures;
    $failures += $passed ? 0 : 1;
    echo $passed ? 'PASS ' : 'FAIL ', $step, $detail === '' ? '' : ' (' . $detail . ')', "\n";
}

$twig = new Environment(new FilesystemLoader(__DIR__ . '/../../bundle/Resources/views/admin'), ['strict_variables' => true]);
$twig->addTokenParser(new Symfony\Bridge\Twig\TokenParser\TransDefaultDomainTokenParser());
$twig->addFilter(new TwigFilter('trans', static fn (string $text): string => $text));
$twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/' . $route));
$twig->addFunction(new TwigFunction('ibexa_content_name', static fn (object $content): string => $content->name));
$template = $twig->load('path.html.twig');

$content = (object) ['id' => 235, 'name' => 'Contact form'];
$expected = [
    'overview' => [[], [], ['Contact form', '<span class="path">7</span>']],
    'list' => [['contentId' => '235'], ['<span class="path">Contact form</span>'], []],
    'collection' => [['collectionId' => '7'], ['>Contact form</a>', '<span class="path">7</span>'], []],
];
$deprecations = [];
foreach ($expected as $page => [$attributes, $shown, $hidden]) {
    $html = $template->render([
        'app' => ['request' => new Request([], [], $attributes)],
        'content' => $content,
        'collection' => (object) ['id' => 7],
    ]);
    $passed = array_filter($shown, static fn (string $part): bool => !str_contains($html, $part)) === []
        && array_filter($hidden, static fn (string $part): bool => str_contains($html, $part)) === [];
    check('The path of the ' . $page, $passed);
}
check('The path has no deprecated call', $deprecations === [], implode(' | ', array_unique($deprecations)));

$collector = (new ReflectionClass(InformationCollectionCollector::class))->newInstanceWithoutConstructor();
$deprecations = [];
$collector->collect(new Request(), new Response());
check('The collector is empty without a form', $collector->getCollectionCount() === 0 && $collector->getCollections() === []);
check('The collector has no deprecated call', $deprecations === [], implode(' | ', array_unique($deprecations)));

exit($failures === 0 ? 0 : 1);
