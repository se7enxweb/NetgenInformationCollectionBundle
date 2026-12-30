<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Persistence\MongoDb;

use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;
use ReflectionProperty;

use function array_map;
use function array_values;
use function is_array;

/**
 * Stores the entities of one class on MongoDB, as Doctrine's ORM does on an SQL database.
 *
 * @template T of object
 */
final class EntityStorage
{
    /**
     * @param class-string<T> $class
     * @param array<string, string> $columns property => column
     */
    public function __construct(
        public readonly Storage $storage,
        private readonly string $class,
        private readonly string $table,
        private readonly array $columns,
    ) {}

    /**
     * @param T $entity
     */
    public function save(object $entity): void
    {
        $row = [];
        foreach ($this->columns as $property => $column) {
            $reflection = new ReflectionProperty($this->class, $property);
            if ($reflection->isInitialized($entity)) {
                $row[$column] = $reflection->getValue($entity);
            }
        }

        if (isset($row['id'])) {
            $this->storage->update($this->table, ['id' => $row['id']], $row);

            return;
        }

        (new ReflectionProperty($this->class, 'id'))->setValue($entity, $this->storage->insert($this->table, $row));
    }

    /**
     * @param array<T> $entities
     */
    public function remove(array $entities): void
    {
        $id = new ReflectionProperty($this->class, 'id');
        $this->storage->delete($this->table, [
            'id' => ['ids' => array_map(static fn (object $entity): int => $id->getValue($entity), array_values($entities))],
        ]);
    }

    /**
     * Without an order the oldest come first, so that pages of a long list fit together. SQL promises no order then.
     *
     * @param array<string, mixed> $criteria property => value or list of values
     * @param array<string, string>|null $orderBy property => ASC or DESC
     *
     * @return T[]
     */
    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        $filter = [];
        foreach ($criteria as $property => $value) {
            $filter[$this->columns[$property]] = is_array($value) ? ['in' => array_values($value)] : $value;
        }

        $order = [];
        foreach ($orderBy ?? [] as $property => $direction) {
            $order[$this->columns[$property]] = $direction === 'DESC' ? -1 : 1;
        }

        return $this->find($filter, $order + ['id' => 1], $limit, $offset);
    }

    /**
     * @param array<string, mixed> $filter as the storage takes it
     * @param array<string, int> $order
     *
     * @return T[]
     */
    public function find(array $filter, array $order = ['id' => 1], ?int $limit = null, ?int $offset = null): array
    {
        // To the storage 0 means no limit
        if ($limit === 0) {
            return [];
        }

        return array_map($this->create(...), $this->storage->find($this->table, $filter, $order, $offset ?? 0, $limit ?? 0));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return T
     */
    private function create(array $row): object
    {
        $entity = new ($this->class)();
        foreach ($this->columns as $property => $column) {
            // The properties do not take null, the ORM leaves them without a value then
            if ($row[$column] !== null) {
                (new ReflectionProperty($this->class, $property))->setValue($entity, $row[$column]);
            }
        }

        return $entity;
    }
}
