<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Factory;

use eZ\Publish\Core\FieldType\BinaryBase\Value as BinaryBaseValue;
use eZ\Publish\Core\FieldType\Image\Value as ImageValue;

/**
 * Finds the files a visitor has uploaded with a form.
 */
final class UploadedFiles
{
    /**
     * A field without an upload has an empty value or the default one of its content type: neither has the path of an upload.
     *
     * @param \EzSystems\EzPlatformContentForms\Data\Content\FieldData[] $fields
     *
     * @return \eZ\Publish\Core\FieldType\Value[]
     */
    public static function inFields(array $fields): array
    {
        $files = [];
        foreach ($fields as $field) {
            $value = $field->value;
            if (($value instanceof BinaryBaseValue || $value instanceof ImageValue) && !empty($value->inputUri)) {
                $files[] = $value;
            }
        }

        return $files;
    }
}
