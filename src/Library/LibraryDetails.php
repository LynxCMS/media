<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Languages\LanguageRegistry;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaTables;

/**
 * A library file's details on its row (ADR-0162): alt text and description per language, tags,
 * focus point, decorative switch and folder. Details the input leaves out keep their values; a
 * language's empty text removes it.
 *
 * @internal
 */
final readonly class LibraryDetails
{
    private const int MAX_TEXT = 1000;

    /** A language's texts of a library file (lynx_media_texts). */
    private const array TEXT_COLUMNS = ['alt', 'description', 'captions', 'transcript'];

    public function __construct(private LanguageRegistry $languages) {}

    /**
     * Writes the details given; returns what changed, for the action's record.
     *
     * @param  array<string, mixed>  $details  alt, description, tags, focus, decorative, folder
     * @return array<string, mixed>
     */
    public function save(int $id, array $details): array
    {
        $texts = $this->texts($details);
        $row = $this->row($details);

        if ($row !== []) {
            DB::table(MediaTables::MEDIA)->where('id', $id)->update($row + ['updated_at' => now()]);
        }

        foreach ($texts as $languageId => $columns) {
            $this->saveTexts($id, $languageId, $columns);
        }

        app(LibraryFallback::class)->forget();

        return array_intersect_key($details, array_flip(['alt', 'description', 'tags', 'focus', 'decorative', 'folder']));
    }

    /**
     * Alt text and description by language id, null for a text to remove.
     *
     * @param  array<string, mixed>  $details
     * @return array<int, array<string, string|null>>
     */
    private function texts(array $details): array
    {
        $texts = [];

        foreach (['alt', 'description'] as $column) {
            foreach (Value::map($details[$column] ?? []) as $code => $text) {
                $language = $this->languages->find((string) $code) ?? throw ValidationException::withMessages(["{$column}.{$code}" => Value::string(__('lynx::validation.language.missing', ['language' => $code]))]);
                $clean = trim(Value::string($text));
                $texts[(int) $language->id][$column] = $clean === '' ? null : mb_substr($clean, 0, self::MAX_TEXT);
            }
        }

        return $texts;
    }

    /**
     * @param  array<string, mixed>  $details
     * @return array<string, mixed>
     */
    private function row(array $details): array
    {
        $row = [];

        if (array_key_exists('tags', $details)) {
            $list = is_string($details['tags']) ? explode(',', $details['tags']) : Value::list($details['tags']);
            $row['tags'] = json_encode(array_values(array_unique(array_filter(array_map(fn (mixed $tag): string => trim(Value::string($tag)), $list)))));
        }

        if (array_key_exists('focus', $details)) {
            $focus = Value::map($details['focus']);
            $row['focus'] = json_encode(['x' => Value::int($focus['x'] ?? 50), 'y' => Value::int($focus['y'] ?? 50), 'zoom' => Value::int($focus['zoom'] ?? 0)]);
        }

        if (array_key_exists('decorative', $details)) {
            $row['is_decorative'] = (bool) $details['decorative'];
        }

        if (array_key_exists('folder', $details)) {
            $row['folder_id'] = $details['folder'] === null ? null : Value::int($details['folder']);
        }

        return $row;
    }

    /**
     * Writes a language's texts, keeping the columns not given; the row goes once all are empty.
     *
     * @param  array<string, string|null>  $columns  alt, description, captions (a path), transcript
     */
    public function saveTexts(int $id, int $languageId, array $columns): void
    {
        $key = ['media_id' => $id, 'language_id' => $languageId];
        $current = (array) (DB::table(MediaTables::TEXTS)->where($key)->first(self::TEXT_COLUMNS) ?? []);
        $merged = array_map(fn (string $column): ?string => isset($current[$column]) ? Value::string($current[$column]) : null, array_combine(self::TEXT_COLUMNS, self::TEXT_COLUMNS));

        foreach ($columns as $column => $value) {
            $merged[$column] = $value;
        }

        if (array_filter($merged, fn (?string $value): bool => $value !== null) === []) {
            DB::table(MediaTables::TEXTS)->where($key)->delete();
        } else {
            DB::table(MediaTables::TEXTS)->updateOrInsert($key, $merged);
        }
    }
}
