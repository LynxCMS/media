<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Languages\LanguageRegistry;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\AudioType;
use LynxCms\Media\Fields\Captions;
use LynxCms\Media\MediaPaths;
use LynxCms\Media\MediaTables;
use LynxCms\Media\Uploads\StoredName;
use stdClass;

/**
 * A library video's poster and captions, and a library audio file's transcript (ADR-0167, amended
 * 2026-12-11). Captions arrive as WebVTT text and are stored as a file in the library file's
 * folder; the file they replace is deleted once the transaction commits, and so is a new one
 * written only then, so a refused or dry run writes nothing.
 *
 * @internal
 */
final readonly class LibraryAvDetails
{
    public const array KEYS = ['poster', 'captions', 'transcript'];

    public function __construct(private MediaPaths $paths, private LanguageRegistry $languages, private LibraryDetails $details) {}

    /**
     * Writes the poster, captions and transcript given; returns what changed, for the action's record.
     *
     * @param  stdClass  $row  the library file's row: id, path, mime
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function save(stdClass $row, array $input, bool $isDryRun): array
    {
        $given = array_intersect_key($input, array_flip(self::KEYS));
        $this->checkKind(Value::string($row->mime), $given);
        $id = Value::int($row->id);

        if (array_key_exists('poster', $given)) {
            $poster = $given['poster'] === null ? null : $this->posterId(Value::int($given['poster']), $id);
            DB::table(MediaTables::MEDIA)->where('id', $id)->update(['poster_id' => $poster, 'updated_at' => now()]);
        }

        foreach ($this->texts($given) as $languageId => $columns) {
            $this->details->saveTexts($id, $languageId, $this->stored($id, $languageId, $columns, $isDryRun));
        }

        app(LibraryFallback::class)->forget();

        return array_map(fn (mixed $value): mixed => is_array($value) ? array_map(fn (mixed $text): ?string => $text === null ? null : mb_substr(Value::string($text), 0, 80), $value) : $value, $given);
    }

    /** @param  array<string, mixed>  $given */
    private function checkKind(string $mime, array $given): void
    {
        $isVideo = str_starts_with($mime, 'video/');
        $isAudio = str_starts_with($mime, 'audio/');

        foreach (['poster' => $isVideo, 'captions' => $isVideo, 'transcript' => $isAudio] as $key => $fits) {
            if (array_key_exists($key, $given) && ! $fits) {
                throw ValidationException::withMessages([$key => Value::string(__('lynx-media::validation.library.'.($key === 'transcript' ? 'not_audio' : 'not_video')))]);
            }
        }
    }

    private function posterId(int $poster, int $id): int
    {
        $image = DB::table(MediaTables::MEDIA)->where('id', $poster)->whereNull('home_page_id')->first(['id', 'mime']);

        if ($image === null || $poster === $id || ! str_starts_with(Value::string($image->mime), 'image/')) {
            throw ValidationException::withMessages(['poster' => Value::string(__('lynx-media::validation.poster'))]);
        }

        return $poster;
    }

    /**
     * Captions (WebVTT text) and transcripts by language id, null for one to remove.
     *
     * @param  array<string, mixed>  $given
     * @return array<int, array<string, string|null>>
     */
    private function texts(array $given): array
    {
        $texts = [];

        foreach (['captions', 'transcript'] as $column) {
            foreach (Value::map($given[$column] ?? []) as $code => $text) {
                $language = $this->languages->find((string) $code) ?? throw ValidationException::withMessages(["{$column}.{$code}" => Value::string(__('lynx::validation.language.missing', ['language' => $code]))]);
                $clean = trim(Value::string($text));
                $texts[(int) $language->id][$column] = $clean === '' ? null : ($column === 'captions'
                    ? $this->vtt(Value::string($text), "{$column}.{$code}")
                    : mb_substr($clean, 0, AudioType::TRANSCRIPT_LENGTH));
            }
        }

        return $texts;
    }

    private function vtt(string $contents, string $key): string
    {
        try {
            return Captions::checked($contents);
        } catch (ValidationException) {
            throw ValidationException::withMessages([$key => Value::string(__('lynx-media::validation.captions'))]);
        }
    }

    /**
     * The columns to store: captions text becomes a new file's path, written after the commit,
     * and the file it replaces is deleted then.
     *
     * @param  array<string, string|null>  $columns
     * @return array<string, string|null>
     */
    private function stored(int $id, int $languageId, array $columns, bool $isDryRun): array
    {
        if (! array_key_exists('captions', $columns)) {
            return $columns;
        }

        $old = DB::table(MediaTables::TEXTS)->where(['media_id' => $id, 'language_id' => $languageId])->value('captions');
        $contents = $columns['captions'];
        $columns['captions'] = $contents === null ? null : StoredName::in("library/{$id}", 'captions-'.$this->languages->find($languageId)?->code, Captions::EXTENSION);

        if (! $isDryRun) {
            $disk = $this->paths->disk(false);
            $new = $columns['captions'];
            DB::afterCommit(function () use ($disk, $old, $new, $contents): void {
                if ($new !== null && $contents !== null) {
                    $disk->put($this->paths->path($new), $contents);
                }

                if (is_string($old) && $old !== '') {
                    $disk->delete($this->paths->path($old));
                }
            });
        }

        return $columns;
    }
}
