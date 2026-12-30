<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Persistence\Gateway;

use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;
use Netgen\InformationCollection\Core\Persistence\MongoDb\InformationCollections;

use function array_column;
use function array_slice;
use function count;
use function usort;

/**
 * Finds the contents with collected information on MongoDB.
 */
final class MongoDb extends DoctrineDatabase
{
    public function __construct(
        private readonly Storage $storage,
    ) {}

    public function getContentsWithCollectionsCount(): int
    {
        return $this->storage->readAtOnce(fn (): int => count($this->findContents()));
    }

    public function getObjectsWithCollections(int $limit, int $offset): array
    {
        return array_slice($this->storage->readAtOnce($this->findMainNodes(...)), $offset, $limit);
    }

    /**
     * @return array<array{content_id: int, main_node_id: int|null}>
     */
    private function findMainNodes(): array
    {
        $contents = $this->findContents();
        $types = array_column($this->storage->findColumns('ibexa_content_type', ['id']), 'id', 'id');
        $nodes = [];
        foreach ($this->storage->findColumns(
            'ibexa_content_tree',
            ['contentobject_id', 'main_node_id'],
            ['contentobject_id' => ['ids' => array_column($contents, 'id')]],
        ) as $node) {
            $nodes[$node['contentobject_id']][(int) $node['main_node_id']] = $node['main_node_id'];
        }

        $rows = [];
        foreach ($contents as $content) {
            if (!isset($types[$content['content_type_id']])) {
                continue;
            }

            foreach ($nodes[$content['id']] ?? [null] as $mainNodeId) {
                $rows[] = ['content_id' => $content['id'], 'main_node_id' => $mainNodeId];
            }
        }

        usort($rows, static fn (array $a, array $b): int => [$a['main_node_id'] ?? 0, $a['content_id']] <=> [$b['main_node_id'] ?? 0, $b['content_id']]);

        return $rows;
    }

    /**
     * @return array<array{id: int, content_type_id: int}> those that still exist
     */
    private function findContents(): array
    {
        $ids = array_column($this->storage->findGroups(InformationCollections::COLLECTIONS, ['contentobject_id'], [], 0), 'contentobject_id');

        return $this->storage->findColumns('ibexa_content', ['id', 'content_type_id'], ['id' => ['ids' => $ids]]);
    }
}
