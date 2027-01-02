<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Project;

use App\Kernel;
use eZ\Publish\API\Repository\Values\Content\Content;
use eZ\Publish\API\Repository\Values\Content\Field;
use eZ\Publish\API\Repository\Values\Content\Location;
use eZ\Publish\Core\FieldType\BinaryFile\Value as BinaryFileValue;
use eZ\Publish\Core\FieldType\Checkbox\Value as CheckboxValue;
use eZ\Publish\Core\FieldType\EmailAddress\Value as EmailAddressValue;
use eZ\Publish\Core\FieldType\Integer\Value as IntegerValue;
use eZ\Publish\Core\FieldType\TextLine\Value as TextLineValue;
use eZ\Publish\Core\FieldType\Value;
use eZ\Publish\Core\Repository\Values\ContentType\ContentType;
use eZ\Publish\Core\Repository\Values\ContentType\FieldDefinition;
use EzSystems\EzPlatformContentForms\Data\Content\FieldData;
use Netgen\InformationCollection\API\Value\InformationCollectionStruct;
use PHPUnit\Framework\TestCase;

/**
 * The rules of the content type apply to a form that was sent. Runs in a project, see .github/workflows/tests.yml.
 *
 * @coversNothing
 */
final class FormRulesTest extends TestCase
{
    /**
     * @dataProvider fields
     */
    public function testAFieldThatBreaksItsRuleIsReportedAtThatField(string $type, Value $wrong, Value $right, array $rules = []): void
    {
        $faults = $this->faults($type, $wrong, $rules);

        self::assertCount(1, $faults);
        self::assertStringStartsWith('fieldsData[trial].value', $faults[0]);
        self::assertSame([], $this->faults($type, $right, $rules));
    }

    public static function fields(): array
    {
        return [
            'a required text is empty' => ['ezstring', new TextLineValue(), new TextLineValue('Trial')],
            'an address has the wrong format' => ['ezemail', new EmailAddressValue('not-an-address'), new EmailAddressValue('one@example.com')],
            'a box is not ticked' => ['ezboolean', new CheckboxValue(false), new CheckboxValue(true)],
            'a number is too high' => [
                'ezinteger',
                new IntegerValue(99),
                new IntegerValue(5),
                ['IntegerValueValidator' => ['minIntegerValue' => 1, 'maxIntegerValue' => 10]],
            ],
            'a required file is missing' => ['ezbinaryfile', new BinaryFileValue(), self::file(1000)],
            'a file is too large' => [
                'ezbinaryfile',
                self::file(1500000),
                self::file(1000),
                ['FileSizeValidator' => ['maxFileSize' => 1]],
            ],
        ];
    }

    private static function file(int $size): BinaryFileValue
    {
        return new BinaryFileValue(['inputUri' => '/tmp/phpUpload', 'fileName' => 'application.pdf', 'fileSize' => $size]);
    }

    /**
     * @return string[] the places of the faults
     */
    private function faults(string $type, Value $value, array $rules): array
    {
        $kernel = new Kernel('prod', false);
        $kernel->boot();

        $struct = new InformationCollectionStruct(
            $this->getMockForAbstractClass(Content::class),
            $this->getMockForAbstractClass(Location::class),
            new ContentType(['identifier' => 'trial']),
            [
                new FieldData([
                    'fieldDefinition' => new FieldDefinition([
                        'identifier' => 'trial',
                        'fieldTypeIdentifier' => $type,
                        'isRequired' => true,
                        'isInfoCollector' => true,
                        'validatorConfiguration' => $rules,
                        'fieldSettings' => [],
                    ]),
                    'field' => new Field(['languageCode' => 'eng-GB']),
                    'value' => $value,
                ]),
            ]
        );

        $places = [];
        foreach ($kernel->getContainer()->get('validator')->validate($struct) as $fault) {
            $places[] = $fault->getPropertyPath();
        }

        return $places;
    }
}
