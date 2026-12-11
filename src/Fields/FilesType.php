<?php

declare(strict_types=1);

namespace LynxCms\Media\Fields;

use LynxCms\Core\Fields\Items\Subfield;
use LynxCms\Media\Values\Pagefile;

/**
 * Files of a page: documents, downloads (ADR-0046).
 *
 * @internal
 */
final class FilesType extends MediaFieldType
{
    public static function name(): string
    {
        return 'files';
    }

    public static function description(): string
    {
        return 'Files that belong to the page (PDFs, documents), sortable, each with a description and tags. Descriptions are per language. Upload with media.store, then save the returned entries.';
    }

    protected function defaultExtensions(): string
    {
        return 'pdf doc docx xls xlsx ppt pptx txt csv zip';
    }

    protected function details(array $values, string $key, array &$errors, array $settings): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, Subfield>  $subfields
     * @param  array<string, mixed>  $library  a library file's details (LibraryFallback)
     */
    protected function file(string $key, array $values, array $subfields, array $library = []): Pagefile
    {
        return new Pagefile($key, $values, $subfields, $library);
    }

    protected function fileClass(): string
    {
        return Pagefile::class;
    }
}
