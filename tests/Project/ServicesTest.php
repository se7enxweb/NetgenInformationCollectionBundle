<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Project;

use App\Kernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * Runs in a project that has the bundle installed, see .github/workflows/tests.yml.
 *
 * @coversNothing
 */
final class ServicesTest extends TestCase
{
    public function testEveryServiceOfTheBundleCanBeMade(): void
    {
        $kernel = new Kernel('prod', false);
        $kernel->boot();
        $container = $kernel->getContainer();
        $ids = $container->getParameter(PublicServicesBundle::PARAMETER);

        $faults = [];
        foreach ($ids as $id) {
            try {
                $service = $container->get($id);
                // the actions are made one by one when a form is sent
                if (!is_object($service)) {
                    $faults[] = $id . ': no object';
                }
            } catch (Throwable $e) {
                $faults[] = $id . ': ' . $e->getMessage();
            }
        }

        self::assertSame([], $faults);
        self::assertSame([], array_diff(self::servicesInTheSettings(), $ids), 'services that are not in the container');
        printf("%d services made\n", count($ids));
    }

    /**
     * @return string[]
     */
    private static function servicesInTheSettings(): array
    {
        $ids = [];
        $root = dirname(__DIR__, 2);
        foreach (['bundle/Resources/config', 'lib/Resources/config', 'lib/Resources/config/core'] as $folder) {
            foreach (glob($root . '/' . $folder . '/*.y*ml') ?: [] as $file) {
                $settings = Yaml::parseFile($file, Yaml::PARSE_CUSTOM_TAGS | Yaml::PARSE_CONSTANT);
                foreach ($settings['services'] ?? [] as $id => $service) {
                    if (is_array($service) && $id[0] !== '_' && empty($service['abstract']) && !isset($service['alias'])) {
                        $ids[] = $id;
                    }
                }
            }
        }

        return $ids;
    }
}
