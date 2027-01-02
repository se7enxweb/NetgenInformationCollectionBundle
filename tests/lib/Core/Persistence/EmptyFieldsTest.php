<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Core\Persistence;

use DateTime;
use eZ\Publish\Core\FieldType\Date\Value as DateValue;
use eZ\Publish\Core\FieldType\DateAndTime\Value as DateAndTimeValue;
use eZ\Publish\Core\FieldType\Float\Value as FloatValue;
use eZ\Publish\Core\FieldType\Integer\Value as IntegerValue;
use eZ\Publish\Core\FieldType\Time\Value as TimeValue;
use eZ\Publish\Core\FieldType\Value;
use eZ\Publish\Core\Repository\Values\ContentType\FieldDefinition;
use Netgen\InformationCollection\API\FieldHandler\CustomLegacyFieldHandlerInterface;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\DateAndTimeFieldHandler;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\DateFieldHandler;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\FloatFieldHandler;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\IntegerFieldHandler;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\TimeFieldHandler;
use PHPUnit\Framework\TestCase;

/**
 * An optional field that the visitor leaves empty is stored like any other.
 */
final class EmptyFieldsTest extends TestCase
{
    /**
     * @dataProvider fields
     */
    public function testAnEmptyFieldIsStored(CustomLegacyFieldHandlerInterface $handler, Value $empty, Value $filled, float $stored): void
    {
        $definition = new FieldDefinition(['id' => 7]);

        $value = $handler->getLegacyValue($empty, $definition);
        self::assertSame([7, 0, 0.0, ''], [$value->getFieldDefinitionId(), $value->getDataInt(), $value->getDataFloat(), $value->getDataText()]);

        $value = $handler->getLegacyValue($filled, $definition);
        self::assertSame(7, $value->getFieldDefinitionId());
        self::assertSame($stored, $value->getDataInt() + $value->getDataFloat());
    }

    public static function fields(): array
    {
        $day = new DateTime('2027-01-02 00:00:00');

        return [
            'a whole number' => [new IntegerFieldHandler(), new IntegerValue(), new IntegerValue(5), 5.0],
            'a number' => [new FloatFieldHandler(), new FloatValue(), new FloatValue(2.5), 2.5],
            'a day' => [new DateFieldHandler(), new DateValue(), new DateValue($day), (float) $day->getTimestamp()],
            'a day with the time' => [new DateAndTimeFieldHandler(), new DateAndTimeValue(), new DateAndTimeValue($day), (float) $day->getTimestamp()],
            'a time' => [new TimeFieldHandler(), new TimeValue(), new TimeValue(3600), 3600.0],
        ];
    }
}
