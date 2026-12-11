<?php

declare(strict_types=1);

namespace LynxCms\Media\Embeds;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Downloads\RemoteFile;
use Throwable;

/**
 * Downloads a video's thumbnail from its site (ADR-0168) through RemoteFile (public servers only)
 * and stores it again as a JPEG, so only a decoded picture reaches the disk. Tries the site's
 * sources best first; when none gives a picture, remembers the failure for a day.
 *
 * @internal
 */
final class FetchEmbedThumbnail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;

    /** Largest thumbnail or oEmbed answer downloaded. */
    private const int MAX_BYTES = 10 * 1024 * 1024;

    /** Picture types a thumbnail may arrive as. */
    private const array IMAGE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];

    private const int QUALITY = 85;

    /** Largest picture decoded, in pixels, as for uploads: a small file can declare a huge canvas. */
    private const int MAX_PIXELS = 50_000_000;

    public function __construct(public string $address) {}

    public function uniqueId(): string
    {
        return $this->address;
    }

    public function handle(EmbedThumbnails $thumbnails): void
    {
        $embed = VideoEmbed::parse($this->address);

        if ($embed === null || ! Value::bool(config('lynx-media.downloads.enabled', true), true)) {
            return;
        }

        foreach ($embed->thumbnailSources() as [$kind, $url]) {
            $picture = $this->picture($kind, $url);

            if ($picture !== null) {
                $thumbnails->store($embed, ...$picture);

                return;
            }
        }

        Log::warning("No thumbnail could be downloaded for the video at [{$this->address}].");
        $thumbnails->failed($embed);
    }

    /**
     * The picture a source gives, as a JPEG with its size; null when it gives none.
     *
     * @param  'image'|'oembed'  $kind
     * @return array{0: string, 1: int, 2: int}|null
     */
    private function picture(string $kind, string $url): ?array
    {
        try {
            $address = $kind === 'oembed' ? $this->oembedThumbnail($url) : $url;

            return $address === null ? null : $this->jpeg(app(RemoteFile::class)->download($address, self::MAX_BYTES)[0]);
        } catch (ValidationException) {
            return null;
        }
    }

    private function oembedThumbnail(string $url): ?string
    {
        $answer = json_decode(app(RemoteFile::class)->download($url, self::MAX_BYTES)[0], true);
        $thumbnail = is_array($answer) ? ($answer['thumbnail_url'] ?? null) : null;

        return is_string($thumbnail) && str_starts_with($thumbnail, 'https://') ? $thumbnail : null;
    }

    /** @return array{0: string, 1: int, 2: int}|null */
    private function jpeg(string $contents): ?array
    {
        // Read from the header before anything decodes it, as uploads are (UploadReader).
        $declared = @getimagesizefromstring($contents);

        if ($declared === false || ! in_array($declared[2], self::IMAGE_TYPES, true) || $declared[0] * $declared[1] > self::MAX_PIXELS) {
            return null;
        }

        try {
            $image = Image::fromBytes($contents)->orient()->toJpeg()->quality(self::QUALITY);

            return [$image->toBytes(), $image->width(), $image->height()];
        } catch (Throwable) {
            return null;
        }
    }
}
