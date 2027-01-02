<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Validation;

use Ibexa\Core\FieldType\Checkbox\Value as CheckboxValue;
use Netgen\InformationCollection\API\Value\InformationCollectionStruct;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

use function in_array;

/**
 * A required checkbox in a form has to be ticked, for example a consent.
 *
 * The field type itself accepts both states, because in an article "no" is an answer as well.
 */
final class RequiredCheckboxes
{
    public static function validate(InformationCollectionStruct $struct, ExecutionContextInterface $context): void
    {
        foreach ($struct->getFieldsData() as $identifier => $fieldData) {
            $definition = $fieldData->fieldDefinition;
            if (!$definition->isRequired || !in_array($definition->fieldTypeIdentifier, ['ezboolean', 'ibexa_boolean'], true)) {
                continue;
            }

            if ($fieldData->value instanceof CheckboxValue && $fieldData->value->bool) {
                continue;
            }

            // A message of the framework, so it is there in every language
            $context->buildViolation('This value should not be blank.')
                ->atPath('fieldsData[' . $identifier . '].value')
                ->addViolation();
        }
    }
}
