<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Persistence\MongoDb;

use DateTimeImmutable;
use DateTimeInterface;
use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;
use Netgen\InformationCollection\Doctrine\Entity\EzInfoCollection;
use Netgen\InformationCollection\Doctrine\Repository\EzInfoCollectionRepository;

use function array_map;

/**
 * Doctrine's ORM has no part in it: other methods inherited from there do not work on MongoDB.
 */
final class CollectionRepository extends EzInfoCollectionRepository
{
    private const array COLUMNS = [
        'id' => 'id',
        'contentObjectId' => 'contentobject_id',
        'created' => 'created',
        'creatorId' => 'creator_id',
        'modified' => 'modified',
        'userIdentifier' => 'user_identifier',
    ];

    /** @var EntityStorage<EzInfoCollection> */
    private EntityStorage $entities;

    public function __construct(Storage $storage)
    {
        $this->entities = new EntityStorage($storage, EzInfoCollection::class, InformationCollections::COLLECTIONS, self::COLUMNS);
    }

    public function save(EzInfoCollection $informationCollection): void
    {
        $this->entities->save($informationCollection);
    }

    public function remove(array $collections): void
    {
        $this->entities->remove($collections);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->entities->findBy($criteria, $orderBy, $limit, $offset);
    }

    public function findOneBy(array $criteria, ?array $orderBy = null): ?object
    {
        return $this->findBy($criteria, $orderBy, 1)[0] ?? null;
    }

    public function findByContentId(int $contentId): array
    {
        return $this->findBy(['contentObjectId' => $contentId]);
    }

    public function findByContentIdOlderThan(int $contentId, DateTimeImmutable $date): array
    {
        return $this->entities->find(['contentobject_id' => $contentId, 'created' => ['lte' => $date->getTimestamp()]]);
    }

    public function getChildrenCount(int $contentId): int
    {
        return $this->entities->storage->count(InformationCollections::COLLECTIONS, ['contentobject_id' => $contentId]);
    }

    public function filterByIntervalOfCreation(int $contentId, DateTimeInterface $startDate, DateTimeInterface $endDate, ?int $limit = null, ?int $offset = null): array
    {
        return array_map(
            static fn (EzInfoCollection $collection): array => ['id' => $collection->getId()],
            $this->entities->find(
                [
                    'contentobject_id' => $contentId,
                    'created' => ['gte' => $startDate->getTimestamp(), 'lte' => $endDate->getTimestamp()],
                ],
                ['id' => 1],
                $limit,
                $offset,
            ),
        );
    }
}
