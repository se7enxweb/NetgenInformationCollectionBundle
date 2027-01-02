<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Project;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Only for ServicesTest: the services of the bundle can be read from the container, also the private and unused ones.
 */
final class PublicServicesBundle extends Bundle implements CompilerPassInterface
{
    public const PARAMETER = 'information_collection_test.services';

    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass($this, PassConfig::TYPE_BEFORE_REMOVING, 1000);
    }

    public function process(ContainerBuilder $container): void
    {
        $ids = [];
        foreach ($container->getDefinitions() as $id => $definition) {
            $own = strpos((string) $definition->getClass(), 'Netgen\\InformationCollection\\') === 0
                || strpos((string) $definition->getClass(), 'Netgen\\Bundle\\InformationCollectionBundle\\') === 0
                || strpos((string) $id, 'netgen_information_collection.') === 0;
            if ($own && !$definition->isAbstract() && !$definition->isSynthetic()) {
                $definition->setPublic(true);
                $ids[] = (string) $id;
            }
        }

        $container->setParameter(self::PARAMETER, $ids);
    }
}
