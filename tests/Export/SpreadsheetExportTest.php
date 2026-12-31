<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\Export;

use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Core\Helper\TranslationHelper;
use Netgen\InformationCollection\API\Export\ExportResponseFormatter;
use Netgen\InformationCollection\API\Value\Export\Export;
use Netgen\InformationCollection\Core\Export\XlsExportResponseFormatter;
use Netgen\InformationCollection\Core\Export\XlsxExportResponseFormatter;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\String\Slugger\AsciiSlugger;

use function file_put_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class SpreadsheetExportTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<ExportResponseFormatter>, string, string, string}>
     */
    public static function provideFormats(): iterable
    {
        yield 'xls' => [XlsExportResponseFormatter::class, 'Xls', 'xls', 'application/vnd.ms-excel'];
        yield 'xlsx' => [XlsxExportResponseFormatter::class, 'Xlsx', 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
    }

    /**
     * @param class-string<ExportResponseFormatter> $class
     */
    #[DataProvider('provideFormats')]
    public function testTheResponseHasTheFile(string $class, string $reader, string $extension, string $contentType): void
    {
        $translationHelper = $this->createStub(TranslationHelper::class);
        $translationHelper->method('getTranslatedContentName')->willReturn('Käse/Brot');

        // Nothing is sent before the response
        $this->expectOutputString('');
        $response = (new $class($translationHelper, new AsciiSlugger()))->format(
            new Export(['Name', 'Message'], [['Ada', 'First']]),
            $this->createStub(Content::class),
        );

        self::assertSame($contentType, $response->headers->get('Content-Type'));
        self::assertSame(
            'attachment; filename=Kase-Brot.' . $extension . "; filename*=utf-8''K%C3%A4se-Brot." . $extension,
            $response->headers->get('Content-Disposition'),
        );

        $path = (string) tempnam(sys_get_temp_dir(), 'export');
        file_put_contents($path, $response->getContent());

        try {
            $rows = IOFactory::createReader($reader)->load($path)->getActiveSheet()->toArray();
        } finally {
            unlink($path);
        }
        self::assertSame([['Name', 'Message'], ['Ada', 'First']], $rows);
    }
}
