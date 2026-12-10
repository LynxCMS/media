<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Database\Query\Builder;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\FilesType;
use LynxCms\Media\Fields\FileTypes;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\Fields\MediaFieldType;
use Symfony\Component\Mime\MimeTypes;

/**
 * What the media library holds (ADR-0166): images, video and audio. Documents in a files field
 * belong to their page and get no row. Uploads to the library itself take an images field's image
 * types, and the video and audio types lynx-media.library.extensions lists, less any FileTypes refuses.
 *
 * @internal
 */
final readonly class LibraryTypes
{
    /** Used when the config leaves the setting out. */
    public const string DEFAULT_EXTENSIONS = 'mp4 webm mov m4v mp3 m4a wav ogg';

    /** The MIME type prefixes of library files. */
    private const array MEDIA_PREFIXES = ['image/', 'video/', 'audio/'];

    public function __construct(private ImagesType $images, private FilesType $files) {}

    /** Whether a file of this MIME type belongs in the library. */
    public static function isMedia(string $mime): bool
    {
        return array_any(self::MEDIA_PREFIXES, fn (string $prefix): bool => str_starts_with(strtolower($mime), $prefix));
    }

    /**
     * Whether files with this extension are media: its main MIME type is an image's, or one of its
     * types is video or audio. Only the main type counts for images, as pdf also maps to image/pdf.
     */
    public static function isMediaExtension(string $extension): bool
    {
        $types = MimeTypes::getDefault()->getMimeTypes(strtolower($extension));

        return str_starts_with($types[0] ?? '', 'image/')
            || array_any($types, fn (string $type): bool => str_starts_with($type, 'video/') || str_starts_with($type, 'audio/'));
    }

    /** Keeps the library's files: rows of images, video and audio. */
    public static function whereMedia(Builder $query, string $column = 'mime'): Builder
    {
        return $query->where(function (Builder $media) use ($column): void {
            foreach (self::MEDIA_PREFIXES as $prefix) {
                $media->orWhereLike($column, $prefix.'%');
            }
        });
    }

    /** @return list<string> every extension the library takes */
    public function extensions(): array
    {
        return array_values(array_unique([...$this->images->extensions([]), ...$this->otherExtensions()]));
    }

    /** The field type whose rules a file with this name follows. */
    public function typeOf(string $name): MediaFieldType
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return in_array($extension, $this->images->extensions([]), true) ? $this->images : $this->files;
    }

    /**
     * The settings a file of that type is checked with, besides its size.
     *
     * @return array<string, mixed>
     */
    public function settingsFor(MediaFieldType $type): array
    {
        return $type === $this->files ? ['extensions' => implode(' ', $this->otherExtensions())] : [];
    }

    /** @return list<string> the video and audio extensions the site lists */
    private function otherExtensions(): array
    {
        $setting = Value::string(config('lynx-media.library.extensions'), self::DEFAULT_EXTENSIONS) ?: self::DEFAULT_EXTENSIONS;
        $extensions = array_values(array_filter(explode(' ', strtolower($setting)), self::isMediaExtension(...)));

        return FileTypes::allowed($extensions);
    }
}
