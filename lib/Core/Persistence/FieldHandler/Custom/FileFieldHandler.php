<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom;

use Ibexa\Contracts\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Core\FieldType\BinaryBase\Value as BinaryBaseValue;
use Ibexa\Core\FieldType\Value;
use Netgen\InformationCollection\API\FieldHandler\CustomFieldHandlerInterface;

/**
 * Keeps the name of an uploaded file in the stored entry. The file itself is not stored.
 */
final class FileFieldHandler implements CustomFieldHandlerInterface
{
    public function supports(Value $value): bool
    {
        return $value instanceof BinaryBaseValue;
    }

    /**
     * @param \Ibexa\Core\FieldType\BinaryBase\Value $value
     */
    public function toString(Value $value, FieldDefinition $fieldDefinition): string
    {
        return (string) $value->fileName;
    }
}
