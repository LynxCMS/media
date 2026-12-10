<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin;

use LynxCms\Admin\AdminAccess;
use LynxCms\Admin\Editor\FieldAddress;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\Library\LibraryFilesInField;

/**
 * The library files a public media field holds, for the field screen under its private switch:
 * fields.update refuses to make the field private while they are there, so each file links to
 * the pages holding it, at the field.
 *
 * @internal
 */
final readonly class FieldLibraryFiles
{
    /** Files listed; the others are counted. */
    private const int FILES = 10;

    /** Pages listed for each file; the others are counted. */
    private const int PAGES = 5;

    public function __construct(private LibraryFilesInField $library, private AdminAccess $access) {}

    /**
     * Null when there is nothing to list: a field being created, not a media field, already
     * private, or holding no library file.
     *
     * @return array{files: list<array{name: string, url: string, pages: list<array{title: string, url: string}>, others: int}>, more: int}|null
     */
    public function of(?string $fieldName): ?array
    {
        $field = $fieldName === null ? null : lynx()->fields->find($fieldName);

        if ($field === null || ! $field->fieldType() instanceof MediaFieldType || MediaFieldType::isPrivate($field->config())) {
            return null;
        }

        $total = $this->library->count($field->id);

        if ($total === 0) {
            return null;
        }

        $files = array_map(fn (array $file): array => [
            'name' => $file['name'],
            'url' => route('lynx.admin.media', ['q' => $file['name']]),
            'pages' => array_map(fn (array $page): array => ['title' => $page['title'], 'url' => FieldAddress::url($page['id'], $field->name, $page['item'] === '' ? null : $page['item'])], $file['pages']),
            'others' => $file['others'],
        ], $this->library->list($field->id, $this->access->actor(), self::FILES, self::PAGES));

        return ['files' => $files, 'more' => $total - count($files)];
    }
}
