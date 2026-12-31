<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Core\Export;

use PhpOffice\PhpSpreadsheet\Writer\IWriter;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\String\Slugger\AsciiSlugger;

use function fopen;
use function rewind;
use function str_replace;
use function stream_get_contents;

/**
 * The file as the content of the response. If the writer sent it by itself, the response would come after it.
 *
 * @internal
 */
final class SpreadsheetResponse
{
    public static function create(IWriter $writer, string $name, string $extension, string $contentType): Response
    {
        $file = fopen('php://temp', 'r+b');
        $writer->save($file);
        rewind($file);

        $name = str_replace(['/', '\\'], '-', $name);

        return new Response((string) stream_get_contents($file), Response::HTTP_OK, [
            'Content-Type' => $contentType,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $name . '.' . $extension,
                (new AsciiSlugger())->slug($name) . '.' . $extension,
            ),
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
