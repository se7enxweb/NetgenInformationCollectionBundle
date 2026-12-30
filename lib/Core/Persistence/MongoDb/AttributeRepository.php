<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Persistence\MongoDb;

use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;
use InvalidArgumentException;
use Netgen\InformationCollection\API\Value\Attribute;
use Netgen\InformationCollection\API\Value\Filter\CollectionId;
use Netgen\InformationCollection\Doctrine\Entity\EzInfoCollectionAttribute;
use Netgen\InformationCollection\Doctrine\Repository\EzInfoCollectionAttributeRepository;

use function explode;

/**
 * Doctrine's ORM has no part in it: other methods inherited from there do not work on MongoDB.
 */
final class AttributeRepository extends EzInfoCollectionAttributeRepository
{
    private const array COLUMNS = [
        'id' => 'id',
        'contentClassAttributeId' => 'contentclass_attribute_id',
        'contentObjectAttributeId' => 'contentobject_attribute_id',
        'contentObjectId' => 'contentobject_id',
        'dataFloat' => 'data_float',
        'dataInt' => 'data_int',
        'dataText' => 'data_text',
        'informationCollectionId' => 'informationcollection_id',
    ];

    /** @var EntityStorage<EzInfoCollectionAttribute> */
    private EntityStorage $entities;

    public function __construct(Storage $storage)
    {
        $this->entities = new EntityStorage($storage, EzInfoCollectionAttribute::class, InformationCollections::ATTRIBUTES, self::COLUMNS);
    }

    public function save(EzInfoCollectionAttribute $infoCollectionAttribute): void
    {
        $this->entities->save($infoCollectionAttribute);
    }

    public function remove(array $attributes): void
    {
        $this->entities->remove($attributes);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->entities->findBy($criteria, $orderBy, $limit, $offset);
    }

    public function findOneBy(array $criteria, ?array $orderBy = null): ?object
    {
        return $this->findBy($criteria, $orderBy, 1)[0] ?? null;
    }

    public function findByCollectionIdAndFieldDefinitionIds(int $collectionId, array $fieldDefinitionIds): array
    {
        return $this->findBy(['informationCollectionId' => $collectionId, 'contentClassAttributeId' => $fieldDefinitionIds]);
    }

    public function updateByCollectionId(CollectionId $collectionId, Attribute $attribute): void
    {
        $value = $attribute->getValue();
        $changed = $this->entities->storage->update(
            InformationCollections::ATTRIBUTES,
            ['informationcollection_id' => $collectionId->getCollectionId(), 'id' => $attribute->getId()],
            ['data_float' => $value->getDataFloat(), 'data_int' => $value->getDataInt(), 'data_text' => $value->getDataText()],
        );

        if ($changed === 0) {
            throw new InvalidArgumentException('Attribute not found.');
        }
    }

    public function findByCollectionId(int $collectionId): array
    {
        return $this->findBy(['informationCollectionId' => $collectionId]);
    }

    public function getCountByContentId(int $contentId): int
    {
        return $this->entities->storage->count(InformationCollections::ATTRIBUTES, ['contentobject_id' => $contentId]);
    }

    public function search(int $contentId, string $searchText): array
    {
        return $this->entities->storage->findColumn(
            InformationCollections::ATTRIBUTES,
            'informationcollection_id',
            // As in SQL, a % in the text stands for any other text
            ['contentobject_id' => $contentId, 'data_text' => ['likeText' => explode('%', '%' . $searchText . '%')]],
        );
    }
}
