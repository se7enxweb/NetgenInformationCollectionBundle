<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Persistence\MongoDb;

use Ibexa\DoctrineSchema\MongoDb\CollectionProvider;

/**
 * The collections of the collected information. Names, fields, types and defaults are those of Exponential, so both
 * can work with one database.
 */
final class InformationCollections implements CollectionProvider
{
    public const string COLLECTIONS = 'ezinfocollection';
    public const string ATTRIBUTES = 'ezinfocollection_attribute';

    /**
     * @return array<string, array{counter: string|null, fields: array<string, array{string, mixed}>, indexes: array<string, array{string[], bool}>}>
     */
    public function getCollections(): array
    {
        return [
            self::COLLECTIONS => [
                'counter' => 'id',
                'fields' => [
                    'id' => ['integer', null],
                    'contentobject_id' => ['integer', 0],
                    'created' => ['integer', 0],
                    'creator_id' => ['integer', 0],
                    'modified' => ['integer', 0],
                    'user_identifier' => ['text', null],
                ],
                'indexes' => [
                    'PRIMARY' => [['id'], true],
                    'ezinfocollection_co_id_created' => [['contentobject_id', 'created'], false],
                ],
            ],
            self::ATTRIBUTES => [
                'counter' => 'id',
                'fields' => [
                    'id' => ['integer', null],
                    'contentclass_attribute_id' => ['integer', 0],
                    'contentobject_attribute_id' => ['integer', null],
                    'contentobject_id' => ['integer', null],
                    'data_float' => ['float', null],
                    'data_int' => ['integer', null],
                    'data_text' => ['text', null],
                    'informationcollection_id' => ['integer', 0],
                ],
                'indexes' => [
                    'PRIMARY' => [['id'], true],
                    'ezinfocollection_attr_cca_id' => [['contentclass_attribute_id'], false],
                    'ezinfocollection_attr_co_id' => [['contentobject_id'], false],
                    'ezinfocollection_attr_coa_id' => [['contentobject_attribute_id'], false],
                    'ezinfocollection_attr_ic_id' => [['informationcollection_id'], false],
                ],
            ],
        ];
    }
}
