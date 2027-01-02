<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Forms;

use DateTime;
use Ibexa\Contracts\ContentForms\Data\Content\FieldData;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Core\FieldType\BinaryFile\Value as FileValue;
use Ibexa\Core\FieldType\Checkbox\Value as CheckboxValue;
use Ibexa\Core\FieldType\Date\Value as DateValue;
use Ibexa\Core\FieldType\DateAndTime\Value as DateAndTimeValue;
use Ibexa\Core\FieldType\Float\Value as FloatValue;
use Ibexa\Core\FieldType\Image\Value as ImageValue;
use Ibexa\Core\FieldType\Integer\Value as IntegerValue;
use Ibexa\Core\FieldType\Value;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Netgen\InformationCollection\API\Exception\EmailNotSentException;
use Netgen\InformationCollection\API\FieldHandler\CustomLegacyFieldHandlerInterface;
use Netgen\InformationCollection\API\Value\InformationCollectionStruct;
use Netgen\InformationCollection\Core\Factory\UploadedFiles;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\DateAndTimeFieldHandler;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\DateFieldHandler;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\FloatFieldHandler;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\IntegerFieldHandler;
use Netgen\InformationCollection\Core\Validation\RequiredCheckboxes;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;

/**
 * What the bundle does with the fields of a form: uploaded files, required checkboxes and empty fields.
 */
final class FormFieldsTest extends TestCase
{
    public function testAFieldWithoutAnUploadHasNoFile(): void
    {
        $fields = [$this->getField(null), $this->getField(new FileValue()), $this->getField(new ImageValue()), $this->getField(new IntegerValue(5))];

        self::assertSame([], UploadedFiles::inFields($fields));
    }

    public function testTheDefaultFileOfAContentTypeIsNoUpload(): void
    {
        $fields = [
            $this->getField(new FileValue(['id' => 'application/default.pdf', 'fileName' => 'default.pdf'])),
            $this->getField(new ImageValue(['id' => 'var/images/default.png', 'fileName' => 'default.png'])),
        ];

        self::assertSame([], UploadedFiles::inFields($fields));
    }

    public function testUploadedFilesAreFound(): void
    {
        $file = new FileValue(['inputUri' => __FILE__, 'fileName' => 'letter.pdf']);
        $image = new ImageValue(['inputUri' => __FILE__, 'fileName' => 'photo.png']);

        self::assertSame([$file, $image], UploadedFiles::inFields([$this->getField($file), $this->getField(new FileValue()), $this->getField($image)]));
    }

    public function testARequiredCheckboxHasToBeTicked(): void
    {
        self::assertSame(['fieldsData[consent].value'], $this->getPathsOfErrors(new CheckboxValue(false), true));
        self::assertSame(['fieldsData[consent].value'], $this->getPathsOfErrors(null, true));
    }

    public function testATickedCheckboxIsAccepted(): void
    {
        self::assertSame([], $this->getPathsOfErrors(new CheckboxValue(true), true));
    }

    public function testACheckboxThatIsNotRequiredCanStayEmpty(): void
    {
        self::assertSame([], $this->getPathsOfErrors(new CheckboxValue(false), false));
    }

    public function testAnEmptyNumberOrDateIsStoredAsEmptyText(): void
    {
        $day = new DateTime('2027-01-02 00:00:00');

        $this->checkHandler(new IntegerFieldHandler(), new IntegerValue(), new IntegerValue(5), 5.0);
        $this->checkHandler(new FloatFieldHandler(), new FloatValue(), new FloatValue(2.5), 2.5);
        $this->checkHandler(new DateFieldHandler(), new DateValue(), new DateValue($day), (float) $day->getTimestamp());
        $this->checkHandler(new DateAndTimeFieldHandler(), new DateAndTimeValue(), new DateAndTimeValue($day), (float) $day->getTimestamp());
    }

    public function testTheMessageForTheLogHasNoAddress(): void
    {
        $exception = new EmailNotSentException('sending the message', '550 5.1.1 <first.last+form@mail.example.com>: unknown user (other@example.org)');

        self::assertSame(
            'Error occurred while trying to send email: sending the message failed with error 550 5.1.1 <(address)>: unknown user ((address))',
            $exception->getMessage()
        );
    }

    private function checkHandler(CustomLegacyFieldHandlerInterface $handler, Value $empty, Value $filled, float $stored): void
    {
        $definition = new FieldDefinition(['id' => 7]);

        $value = $handler->getLegacyValue($empty, $definition);
        self::assertSame([7, 0, 0.0, ''], [$value->getFieldDefinitionId(), $value->getDataInt(), $value->getDataFloat(), $value->getDataText()]);

        $value = $handler->getLegacyValue($filled, $definition);
        self::assertSame(7, $value->getFieldDefinitionId());
        self::assertSame($stored, $value->getDataInt() + $value->getDataFloat());
    }

    /**
     * @return string[]
     */
    private function getPathsOfErrors(?Value $value, bool $isRequired): array
    {
        $field = $this->getField($value, ['identifier' => 'consent', 'fieldTypeIdentifier' => 'ezboolean', 'isRequired' => $isRequired]);
        $struct = new InformationCollectionStruct(
            $this->createStub(Content::class),
            $this->createStub(Location::class),
            $this->createStub(ContentType::class),
            [$field]
        );

        $paths = [];
        foreach (Validation::createValidator()->validate($struct, new Callback([RequiredCheckboxes::class, 'validate'])) as $error) {
            $paths[] = $error->getPropertyPath();
        }

        return $paths;
    }

    private function getField(?Value $value, array $definition = []): FieldData
    {
        return new FieldData(['fieldDefinition' => new FieldDefinition($definition + ['id' => 7]), 'value' => $value]);
    }
}
