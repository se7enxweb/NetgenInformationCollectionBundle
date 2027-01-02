<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Core\Factory;

use eZ\Publish\API\Repository\Values\Content\Content;
use eZ\Publish\API\Repository\Values\Content\Field;
use eZ\Publish\API\Repository\Values\Content\Location;
use eZ\Publish\API\Repository\Values\ContentType\FieldDefinition as APIFieldDefinition;
use eZ\Publish\Core\FieldType\BinaryFile\Value as BinaryFileValue;
use eZ\Publish\Core\FieldType\TextLine\Value as TextLineValue;
use eZ\Publish\Core\Helper\FieldHelper;
use eZ\Publish\Core\Helper\TranslationHelper;
use eZ\Publish\Core\MVC\ConfigResolverInterface;
use eZ\Publish\Core\Repository\Values\ContentType\ContentType;
use eZ\Publish\Core\Repository\Values\ContentType\FieldDefinition;
use EzSystems\EzPlatformContentForms\Data\Content\FieldData;
use Netgen\InformationCollection\API\Value\Event\InformationCollected;
use Netgen\InformationCollection\API\Value\InformationCollectionStruct;
use Netgen\InformationCollection\Core\Factory\EmailDataFactory;
use Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\FileFieldHandler;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * @covers \Netgen\InformationCollection\Core\Factory\EmailDataFactory
 * @covers \Netgen\InformationCollection\Core\Factory\UploadedFiles
 * @covers \Netgen\InformationCollection\Core\Persistence\FieldHandler\Custom\FileFieldHandler
 */
final class EmailDataFactoryTest extends TestCase
{
    /**
     * @dataProvider settings
     */
    public function testTheUploadedFilesAreInTheMailWhenTheSettingAllowsIt(?array $attachments, bool $sent): void
    {
        $file = new BinaryFileValue(['inputUri' => '/tmp/phpUpload', 'fileName' => 'application.pdf', 'fileSize' => 8]);
        $fields = [];
        foreach (['name' => new TextLineValue('Trial'), 'file' => $file, 'letter' => new BinaryFileValue(), 'none' => null] as $identifier => $value) {
            $fields[] = new FieldData([
                'fieldDefinition' => new FieldDefinition(['identifier' => $identifier]),
                'field' => new Field(),
                'value' => $value,
            ]);
        }

        $config = ['templates' => ['default' => 'mail', 'content_types' => []], 'default_variables' => []];
        if ($attachments !== null) {
            $config['attachments'] = $attachments;
        }
        $configResolver = $this->createMock(ConfigResolverInterface::class);
        $configResolver->method('getParameter')->willReturn(['email' => $config]);

        $factory = new EmailDataFactory(
            $configResolver,
            $this->createMock(TranslationHelper::class),
            $this->createMock(FieldHelper::class),
            new Environment(new ArrayLoader([
                'mail' => '{% block recipient %}one@example.com{% endblock %}{% block sender %}site@example.com{% endblock %}'
                    . '{% block subject %}Application{% endblock %}{% block email %}Hello{% endblock %}',
            ]))
        );

        $content = $factory->build(new InformationCollected(
            new InformationCollectionStruct(
                $this->getMockForAbstractClass(Content::class),
                $this->getMockForAbstractClass(Location::class),
                new ContentType(['identifier' => 'job']),
                $fields
            ),
            []
        ));

        self::assertSame($sent ? [$file] : [], $content->getAttachments());
    }

    public static function settings(): array
    {
        return [
            'on' => [['enabled' => true, 'content_types' => []], true],
            'off' => [['enabled' => false, 'content_types' => []], false],
            'off for this type' => [['enabled' => true, 'content_types' => ['job' => false]], false],
            'on for this type only' => [['enabled' => false, 'content_types' => ['job' => true]], true],
            'not set' => [null, false],
        ];
    }

    public function testTheEntryKeepsTheNameOfTheFile(): void
    {
        $handler = new FileFieldHandler();
        $definition = $this->getMockForAbstractClass(APIFieldDefinition::class);

        self::assertFalse($handler->supports(new TextLineValue('Trial')));
        self::assertTrue($handler->supports(new BinaryFileValue()));
        self::assertSame('', $handler->toString(new BinaryFileValue(), $definition));
        self::assertSame(
            'application.pdf',
            $handler->toString(new BinaryFileValue(['inputUri' => '/tmp/phpUpload', 'fileName' => 'application.pdf']), $definition)
        );
    }
}
