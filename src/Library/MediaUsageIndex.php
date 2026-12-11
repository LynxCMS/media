<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use LynxCms\Core\Support\Tables;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaPaths;
use LynxCms\Media\MediaTables;

/**
 * Keeps the library's rows and usages in step with pages' values (ADR-0161, ADR-0165). A sync
 * adds the row of each public file a page's values hold, removes the row of a file a private field
 * holds, and brings the page's usages in line. A page file another page uses becomes a library
 * file (LibraryAdoption). Runs inside the action that changed the values.
 *
 * @internal
 */
final readonly class MediaUsageIndex
{
    /** Pages read per query. */
    private const int CHUNK = 500;

    public function __construct(private MediaValueScanner $scanner, private MediaPaths $paths, private LibraryAdoption $adoption, private UnusedSince $unused) {}

    /** @param  list<int>  $pageIds */
    public function sync(array $pageIds): void
    {
        foreach (array_chunk(array_values(array_unique($pageIds)), self::CHUNK) as $chunk) {
            $this->syncChunk($chunk);
        }
    }

    /**
     * Every page holding item values, and every page the index lists: a full rebuild.
     *
     * @return int pages synced
     */
    public function syncAll(): int
    {
        $ids = array_values(array_unique([
            ...$this->scanner->pagesWithItems(),
            ...Value::ints(DB::table(MediaTables::USAGES)->distinct()->pluck('page_id')->all()),
        ]));
        $this->sync($ids);

        return count($ids);
    }

    /** @param  list<int>  $pageIds */
    private function syncChunk(array $pageIds): void
    {
        $uses = $this->scanner->scan($pageIds);
        $public = array_values(array_filter($uses, fn (MediaUse $use): bool => ! $use->isPrivate && $use->isMedia()));
        $private = array_values(array_diff(array_map(fn (MediaUse $use): string => $use->file, array_filter($uses, fn (MediaUse $use): bool => $use->isPrivate)), array_map(fn (MediaUse $use): string => $use->file, $public)));
        // Documents belong to their page (ADR-0166): a row one got before stays only if the library
        // itself holds the file.
        $documents = array_values(array_unique(array_map(fn (MediaUse $use): string => $use->file, array_filter($uses, fn (MediaUse $use): bool => ! $use->isPrivate && ! $use->isMedia()))));
        $disk = $this->paths->diskName(false);

        foreach (array_chunk($private, self::CHUNK) as $files) {
            DB::table(MediaTables::MEDIA)->where('disk', $disk)->whereIn('path', $files)->delete();
        }

        foreach (array_chunk($documents, self::CHUNK) as $files) {
            DB::table(MediaTables::MEDIA)->where('disk', $disk)->whereIn('path', $files)->whereNotNull('home_page_id')->delete();
        }

        $ids = $this->rowIds($public, $disk);
        $expected = [];

        foreach ($public as $use) {
            $expected[$use->key($ids[$use->file])] = $use;
        }

        $stored = DB::table(MediaTables::USAGES)->whereIn('page_id', $pageIds)->get();
        $obsolete = [];
        $released = [];

        foreach ($stored as $row) {
            $key = implode('|', [Value::int($row->media_id), Value::int($row->page_id), Value::int($row->field_id), Value::string($row->item_key), $row->language_id === null ? '' : Value::int($row->language_id)]);

            if (isset($expected[$key])) {
                unset($expected[$key]);
            } else {
                $obsolete[] = Value::int($row->id);
                $released[] = Value::int($row->media_id);
            }
        }

        foreach (array_chunk($obsolete, self::CHUNK) as $chunk) {
            DB::table(MediaTables::USAGES)->whereIn('id', $chunk)->delete();
        }

        $inserts = array_map(fn (MediaUse $use): array => ['media_id' => $ids[$use->file], 'page_id' => $use->pageId, 'field_id' => $use->fieldId, 'item_key' => $use->itemKey, 'language_id' => $use->languageId], array_values($expected));

        foreach (array_chunk($inserts, self::CHUNK) as $chunk) {
            DB::table(MediaTables::USAGES)->insert($chunk);
        }

        $this->unused->note(array_values(array_unique($released)), array_values($ids));
        $this->adoption->adopt($pageIds);
    }

    /**
     * The row id of each file, adding the rows missing from what the values say about the files.
     *
     * @param  list<MediaUse>  $uses
     * @return array<string, int> file => row id
     */
    private function rowIds(array $uses, string $disk): array
    {
        $byFile = [];

        foreach ($uses as $use) {
            $byFile[$use->file] ??= $use;
        }

        $ids = [];

        foreach (array_chunk(array_keys($byFile), self::CHUNK) as $files) {
            foreach (DB::table(MediaTables::MEDIA)->where('disk', $disk)->whereIn('path', $files)->get(['id', 'path']) as $row) {
                $ids[Value::string($row->path)] = Value::int($row->id);
            }
        }

        $missing = array_diff_key($byFile, $ids);
        $homes = $this->homePages(array_map(strval(...), array_keys($missing)));
        $now = now();

        foreach ($missing as $file => $use) {
            $row = $this->newRow((string) $file, $use->facts, $disk) + ['home_page_id' => $homes[(string) $file] ?? null, 'created_at' => $now, 'updated_at' => $now];
            $ids[$file] = (int) DB::table(MediaTables::MEDIA)->insertGetId($row);
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed>
     */
    private function newRow(string $file, array $facts, string $disk): array
    {
        return [
            'disk' => $disk,
            'path' => $file,
            'name' => Value::string($facts['name'] ?? '') ?: basename($file),
            'mime' => mb_substr(Value::string($facts['mime'] ?? ''), 0, 128),
            'bytes' => Value::int($facts['bytes'] ?? 0),
            'width' => isset($facts['width']) ? Value::int($facts['width']) : null,
            'height' => isset($facts['height']) ? Value::int($facts['height']) : null,
        ];
    }

    /**
     * The page whose folder holds each file ("42/photo.jpg"): a draft's file belongs to its page,
     * and a file of a page no longer there to no page.
     *
     * @param  list<string>  $files
     * @return array<string, int> file => page id
     */
    private function homePages(array $files): array
    {
        $folders = [];

        foreach ($files as $file) {
            $folder = strstr($file, '/', true);

            if ($folder !== false && ctype_digit($folder)) {
                $folders[$file] = (int) $folder;
            }
        }

        $owners = [];

        foreach (array_chunk(array_values(array_unique($folders)), self::CHUNK) as $chunk) {
            foreach (DB::table(Tables::PAGES)->whereIn('id', $chunk)->get(['id', 'draft_of']) as $row) {
                $owners[Value::int($row->id)] = Value::int($row->draft_of ?? $row->id);
            }
        }

        return array_filter(array_map(fn (int $folder): ?int => $owners[$folder] ?? null, $folders), fn (?int $id): bool => $id !== null);
    }
}
