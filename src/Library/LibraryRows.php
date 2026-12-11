<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaTables;
use stdClass;

/**
 * Reads of one library row for the admin's details dialog: the row, its texts, its uses, whether
 * pages use it and which field its first use is in.
 *
 * @internal
 */
final readonly class LibraryRows
{
    public function find(int $id): ?stdClass
    {
        $row = DB::table(MediaTables::MEDIA)->where('id', $id)->first();

        return $row instanceof stdClass ? $row : null;
    }

    /** The row of a stored file, by its disk's name and its path (ADR-0165). */
    public function findByPath(string $disk, string $path): ?stdClass
    {
        $row = DB::table(MediaTables::MEDIA)->where('disk', $disk)->where('path', $path)->first();

        return $row instanceof stdClass ? $row : null;
    }

    /**
     * Alt text and description by language id.
     *
     * @return array<int, array{alt: string, description: string, transcript: string}>
     */
    public function texts(int $id): array
    {
        $texts = [];

        foreach (DB::table(MediaTables::TEXTS)->where('media_id', $id)->get(['language_id', 'alt', 'description', 'transcript']) as $text) {
            $texts[Value::int($text->language_id)] = ['alt' => Value::string($text->alt ?? ''), 'description' => Value::string($text->description ?? ''), 'transcript' => Value::string($text->transcript ?? '')];
        }

        return $texts;
    }

    /**
     * The file's uses, oldest first.
     *
     * @return list<array{page: int, field: int, item: string}>
     */
    public function usages(int $id): array
    {
        return array_values(array_map(
            fn (object $usage): array => ['page' => Value::int($usage->page_id), 'field' => Value::int($usage->field_id), 'item' => Value::string($usage->item_key ?? '')],
            DB::table(MediaTables::USAGES)->where('media_id', $id)->orderBy('id')->get(['page_id', 'field_id', 'item_key'])->all(),
        ));
    }

    public function isUsed(int $id): bool
    {
        return DB::table(MediaTables::USAGES)->where('media_id', $id)->exists();
    }

    /** The field of the file's first use, such as the uploading page's gallery. */
    public function firstFieldId(int $id): ?int
    {
        $fieldId = DB::table(MediaTables::USAGES)->where('media_id', $id)->orderBy('id')->value('field_id');

        return $fieldId === null ? null : Value::int($fieldId);
    }
}
