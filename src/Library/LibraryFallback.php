<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use LynxCms\Core\Languages\LanguageRegistry;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaPaths;
use LynxCms\Media\MediaTables;
use stdClass;

/**
 * The details a page reads from a library file's row when its own value leaves them out
 * (ADR-0162): alt text and description per language, tags, focus point and decorative. The rows
 * of a field's files are read together and kept for the request; a change to a row forgets them.
 *
 * @internal
 */
final class LibraryFallback
{
    /** @var array<string, array<string, mixed>> file => its row's details, [] for a page file */
    private array $known = [];

    public function __construct(private readonly MediaPaths $paths, private readonly LanguageRegistry $languages) {}

    /**
     * Reads the rows of the files not read yet: one query for the rows, one for their texts.
     *
     * @param  list<string>  $files
     */
    public function load(array $files): void
    {
        $missing = array_values(array_diff(array_unique($files), array_keys($this->known)));

        if ($missing === []) {
            return;
        }

        $this->known += array_fill_keys($missing, []);
        $rows = DB::table(MediaTables::MEDIA)->where('disk', $this->paths->diskName(false))->whereIn('path', $missing)
            ->whereNull('home_page_id')->get(['id', 'path', 'tags', 'focus', 'is_decorative'])->keyBy('id');

        foreach ($rows as $row) {
            $this->known[Value::string($row->path)] = $this->rowDetails($row);
        }

        $paths = $rows->map(fn (object $row): string => Value::string($row->path))->all();

        foreach ($rows->isEmpty() ? [] : DB::table(MediaTables::TEXTS)->whereIn('media_id', $rows->keys()->all())->get() as $text) {
            $this->addText($paths[Value::int($text->media_id)], Value::int($text->language_id), $text);
        }
    }

    /**
     * The details of a library file's row, read by load(); [] for a page file.
     *
     * @return array<string, mixed>
     */
    public function details(string $file): array
    {
        return $this->known[$file] ?? [];
    }

    /**
     * A file's values with its row's details under the page's own: texts per language, tags when
     * the page has none, and the focus point and decorative switch when the page has none of its own.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $row  details()
     * @return array<string, mixed>
     */
    public static function under(array $values, array $row): array
    {
        if ($row === []) {
            return $values;
        }

        foreach (['alt', 'description'] as $text) {
            $values[$text] = Value::map($values[$text] ?? []) + Value::map($row[$text] ?? []);
        }

        $values['tags'] = Value::list($values['tags'] ?? []) !== [] ? $values['tags'] : $row['tags'];
        $values['decorative'] = ($values['decorative'] ?? null) === null ? (bool) $row['decorative'] : (bool) $values['decorative'];
        if (Value::map($values['focus'] ?? []) === [] && ($row['focus'] ?? null) !== null) {
            $values['focus'] = $row['focus'];
        }

        return $values;
    }

    /** Forgets what was read: a library file's details changed. */
    public function forget(): void
    {
        $this->known = [];
    }

    /** @return array<string, mixed> */
    private function rowDetails(stdClass $row): array
    {
        $focus = json_decode(Value::string($row->focus ?? ''), true);

        return [
            'alt' => [],
            'description' => [],
            'tags' => Value::strings(json_decode(Value::string($row->tags ?? ''), true) ?? []),
            'focus' => is_array($focus) ? $focus : null,
            'decorative' => (bool) $row->is_decorative,
        ];
    }

    private function addText(string $file, int $languageId, stdClass $text): void
    {
        $code = $this->languages->find($languageId)?->code;

        foreach (['alt', 'description'] as $column) {
            $value = Value::string($text->{$column} ?? '');

            if ($code !== null && $value !== '') {
                $texts = Value::map($this->known[$file][$column] ?? []);
                $texts[(string) $code] = $value;
                $this->known[$file][$column] = $texts;
            }
        }
    }
}
