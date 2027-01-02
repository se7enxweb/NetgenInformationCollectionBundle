<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom;

use eZ\Publish\API\Repository\Values\ContentType\FieldDefinition;
use eZ\Publish\Core\FieldType\BinaryBase\Value as BinaryBaseValue;
use eZ\Publish\Core\FieldType\Value;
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
     * @param \eZ\Publish\Core\FieldType\BinaryBase\Value $value
     */
    public function toString(Value $value, FieldDefinition $fieldDefinition): string
    {
        return (string) $value->fileName;
    }
}
