<?php

declare(strict_types=1);

namespace LynxCms\Media\Embeds;

use Illuminate\Support\Facades\Cache;
use LynxCms\Contracts\Pages\PageCache;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaPaths;
use LynxCms\Media\Values\Pageimage;

/**
 * Videos' thumbnails from their sites (ADR-0168), stored as JPEGs on the public media disk with no
 * media library row. Their sizes are kept in the cache, read again from the file when it is
 * cleared. A thumbnail not stored yet is queued, and the page is kept out of the page cache until
 * it is, as queued image sizes are; a failed download is not queued again for a day.
 *
 * @internal
 */
final readonly class EmbedThumbnails
{
    public const int FAILED_SECONDS = 86400;

    public function __construct(private MediaPaths $paths) {}

    /** The stored thumbnail as an image, or null after queuing its download. */
    public function image(VideoEmbed $embed): ?Pageimage
    {
        $size = $this->size($embed);

        if ($size !== null) {
            return new Pageimage('embed-'.$embed->site.'-'.$embed->id, ['file' => $embed->thumbnailFile(), 'width' => $size[0], 'height' => $size[1], 'mime' => 'image/jpeg']);
        }

        if (! $this->hasFailed($embed) && Value::bool(config('lynx-media.downloads.enabled', true), true)) {
            FetchEmbedThumbnail::dispatch($embed->address);
            request()->attributes->set(PageCache::SKIP, true);
        }

        return null;
    }

    /** Stores a thumbnail, a JPEG of $width × $height. */
    public function store(VideoEmbed $embed, string $jpeg, int $width, int $height): void
    {
        $this->paths->disk(false)->put($this->paths->path($embed->thumbnailFile()), $jpeg);
        Cache::forever($this->key($embed), [$width, $height]);
        Cache::forget($this->key($embed).':failed');
    }

    public function failed(VideoEmbed $embed): void
    {
        Cache::put($this->key($embed).':failed', true, self::FAILED_SECONDS);
    }

    public function hasFailed(VideoEmbed $embed): bool
    {
        return Cache::has($this->key($embed).':failed');
    }

    /** @return array{0: int, 1: int}|null */
    private function size(VideoEmbed $embed): ?array
    {
        $known = Cache::get($this->key($embed));

        if (is_array($known)) {
            return [Value::int($known[0] ?? 0), Value::int($known[1] ?? 0)];
        }

        $disk = $this->paths->disk(false);
        $path = $this->paths->path($embed->thumbnailFile());
        $size = $disk->exists($path) ? @getimagesizefromstring((string) $disk->get($path)) : false;

        if ($size === false) {
            return null;
        }

        Cache::forever($this->key($embed), [$size[0], $size[1]]);

        return [$size[0], $size[1]];
    }

    private function key(VideoEmbed $embed): string
    {
        return 'lynx-media:embed:'.$embed->site.'-'.$embed->id;
    }
}
