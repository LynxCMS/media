<?php

declare(strict_types=1);

namespace LynxCms\Media\Fields;

use Closure;
use LynxCms\Core\Fields\Items\Subfield;
use LynxCms\Core\Pages\Saving\SavingPage;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Library\LibraryRows;
use LynxCms\Media\MediaPaths;
use LynxCms\Media\Values\Pagevideo;

/**
 * Videos of a page (ADR-0167): each with a poster (a media library image, or a frame of the video
 * stored for the page) and captions per language, besides a description per language and tags.
 * Templates show them with <x-lynx-video>.
 *
 * @internal
 */
final class VideosType extends MediaFieldType
{
    /** Image types a poster may have. */
    private const array POSTER_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];

    /** A frame the editor captures from the video, stored for the page as its poster. */
    public const string FRAME_EXTENSION = 'jpg';

    public static function name(): string
    {
        return 'videos';
    }

    public static function description(): string
    {
        return 'Videos that belong to the page, sortable, each with a poster ("poster": the file of a media library image, or a JPEG frame stored with media.store to this field), captions per language ("captions": {"en": file}, WebVTT files stored with media.store to this field) and a description and tags. Upload with media.store, then save the returned entries.';
    }

    protected function defaultExtensions(): string
    {
        return 'mp4 webm mov m4v';
    }

    /** Its own types, WebVTT captions, and JPEG frames for posters. */
    public function uploadExtensions(array $settings): array
    {
        return [...$this->extensions($settings), Captions::EXTENSION, self::FRAME_EXTENSION];
    }

    public function imageExtensions(array $settings): array
    {
        return [self::FRAME_EXTENSION];
    }

    /**
     * Whether a video's poster is a frame stored for its page, as saving decided. A library image
     * can also live in a page's folder (a page file another page used, ADR-0166), so the path
     * alone can't tell.
     *
     * @param  array<string, mixed>  $values  the video's stored values
     */
    public static function isFrame(array $values): bool
    {
        return Value::string($values['poster'] ?? '') !== '' && Value::bool($values['poster_frame'] ?? null);
    }

    public function relatedFiles(array $values): array
    {
        return [...array_values(Captions::of($values)), ...(self::isFrame($values) ? [Value::string($values['poster'])] : [])];
    }

    protected function mapRelatedFiles(array $values, Closure $map): array
    {
        $captions = Captions::of($values);
        if (self::isFrame($values)) {
            $values['poster'] = Value::string($map(Value::string($values['poster'])));
        }

        return $captions === [] ? $values : ['captions' => array_map(fn (string $file): string => Value::string($map($file)), $captions)] + $values;
    }

    protected function details(array $values, string $key, array &$errors, array $settings): array
    {
        return $this->poster($values, "{$key}.poster", $errors, $settings) + [
            'captions' => $this->captions(Value::map($values['captions'] ?? []), $settings, "{$key}.captions", $errors),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, Subfield>  $subfields
     * @param  array<string, mixed>  $library  a library file's details (LibraryFallback)
     */
    protected function file(string $key, array $values, array $subfields, array $library = []): Pagevideo
    {
        return new Pagevideo($key, $values, $subfields, $library);
    }

    protected function fileClass(): string
    {
        return Pagevideo::class;
    }

    /**
     * The poster: a library image the actor may see, or a frame stored in the saved page's folder,
     * whose size is kept as library images keep theirs in their row.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $errors
     * @param  array<string, mixed>  $settings
     * @return array{poster: ?string, poster_width: ?int, poster_height: ?int}
     */
    private function poster(array $values, string $key, array &$errors, array $settings): array
    {
        $file = Value::string($values['poster'] ?? '');

        if ($file === '') {
            return ['poster' => null, 'poster_frame' => null, 'poster_width' => null, 'poster_height' => null];
        }

        // Any image the library holds is a library poster; anything else must be a frame of this page.
        $isFrame = ! $this->isLibraryImage($file);
        $facts = app(StoredFileCheck::class)->facts($file, $isFrame && self::isPrivate($settings), true, self::POSTER_EXTENSIONS);

        // No facts: nothing is checked, as for the site's code and superusers (StoredFileCheck).
        if ($facts !== [] && (is_string($facts) || ($isFrame && ! $this->isPageFile($file)))) {
            $errors[$key] = Value::string(__('lynx-media::validation.poster'));
        }

        $size = is_array($facts) && $facts !== [] ? $facts : ['width' => $values['poster_width'] ?? null, 'height' => $values['poster_height'] ?? null];

        return [
            'poster' => $file,
            'poster_frame' => $isFrame ?: null,
            'poster_width' => $isFrame ? Value::nullableInt($size['width'] ?? null) : null,
            'poster_height' => $isFrame ? Value::nullableInt($size['height'] ?? null) : null,
        ];
    }

    /** Whether a file is in the folder of the page being saved (or its draft's page). */
    private function isPageFile(string $file): bool
    {
        return in_array((int) strstr($file, '/', true), app(SavingPage::class)->folders() ?? [], true);
    }

    private function isLibraryImage(string $file): bool
    {
        $row = app(LibraryRows::class)->findByPath(app(MediaPaths::class)->diskName(false), $file);

        return $row !== null && $row->home_page_id === null && str_starts_with(Value::string($row->mime), 'image/');
    }

    /**
     * WebVTT files by a language's code, stored for the page on the field's disk.
     *
     * @param  array<array-key, mixed>  $captions
     * @param  array<string, mixed>  $settings
     * @param  array<string, string>  $errors
     * @return array<string, string>
     */
    private function captions(array $captions, array $settings, string $key, array &$errors): array
    {
        $kept = [];

        foreach ($captions as $language => $file) {
            $file = Value::string($file);

            if ($file === '') {
                continue;
            }

            $facts = app(StoredFileCheck::class)->facts($file, self::isPrivate($settings), false, [Captions::EXTENSION]);
            $isValid = ! is_string($facts) && lynx()->languages->find((string) $language) !== null
                && strtolower(pathinfo($file, PATHINFO_EXTENSION)) === Captions::EXTENSION;

            if (! $isValid) {
                $errors["{$key}.{$language}"] = Value::string(__('lynx-media::validation.captions_file'));
            }

            $kept[(string) $language] = $file;
        }

        return $kept;
    }
}
