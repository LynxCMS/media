<?php

declare(strict_types=1);

namespace LynxCms\Media\Uploads;

use finfo;
use Illuminate\Support\Facades\Image;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Downloads\RemoteFile;
use LynxCms\Media\Fields\Captions;
use LynxCms\Media\Fields\FileTypes;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\Images\ImageLimits;
use Throwable;

/**
 * Reads and checks an upload for media.store, for a page's field or the library: from a URL
 * (public servers only, see RemoteFile) or base64. Checks the extensions, size and dimensions the
 * settings allow and scales images down to their maximum.
 *
 * @internal
 */
final readonly class UploadReader
{
    public const int DEFAULT_MAX_KB = 10240;

    /** Largest image decoded, in pixels: about 8000 × 6000. */
    private const int MAX_PIXELS = 50_000_000;

    /** Image types an images field stores, by getimagesize()'s type, with their extensions. */
    private const array IMAGE_TYPES = [
        IMAGETYPE_JPEG => ['jpg', 'jpeg'],
        IMAGETYPE_PNG => ['png'],
        IMAGETYPE_GIF => ['gif'],
        IMAGETYPE_WEBP => ['webp'],
        IMAGETYPE_AVIF => ['avif'],
    ];

    public function __construct(private RemoteFile $remote) {}

    /**
     * The checked upload.
     *
     * @param  array<string, mixed>  $settings  the media field's, or the library's
     */
    public function read(Input $input, MediaFieldType $type, array $settings): Upload
    {
        $maxBytes = Value::int($settings['max_kb'] ?? self::DEFAULT_MAX_KB, self::DEFAULT_MAX_KB) * 1024;
        [$contents, $name] = $this->contents($input, $maxBytes);

        return $this->check($contents, $name, $type, $settings, $maxBytes);
    }

    /** @param  array<string, mixed>  $settings */
    private function check(string $contents, string $name, MediaFieldType $type, array $settings, int $maxBytes): Upload
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (! in_array($extension, $type->uploadExtensions($settings), true)) {
            throw ValidationException::withMessages(['filename' => Value::string(__('lynx-media::validation.type', ['type' => $extension, 'types' => implode(', ', $type->uploadExtensions($settings))]))]);
        }

        if (strlen($contents) > $maxBytes) {
            throw ValidationException::withMessages(['file' => Value::string(__('lynx-media::validation.too_large'))]);
        }

        if ($extension === Captions::EXTENSION) {
            return new Upload(Captions::checked($contents), $name, $extension, ['bytes' => strlen($contents), 'mime' => Captions::MIME]);
        }

        $isImage = in_array($extension, $type->imageExtensions($settings), true);

        if ($isImage) {
            $extension = $this->imageExtension($contents, $extension, $type->imageExtensions($settings));
        }

        $entry = $isImage ? $this->image($contents, $settings) : ['contents' => $contents, 'mime' => $this->safeMime($contents)];
        $stored = Value::string($entry['contents']);
        $values = ['bytes' => strlen($stored), 'mime' => $entry['mime']] + array_diff_key($entry, ['contents' => true, 'mime' => true]);

        return new Upload($stored, $name, $extension === 'jpeg' ? 'jpg' : $extension, $values);
    }

    /**
     * The content's MIME type. Content a browser runs is refused whatever the file is called, as
     * its extension is (FileTypes): a page's files are served from the site's own address.
     */
    private function safeMime(string $contents): string
    {
        $mime = (string) new finfo(FILEINFO_MIME_TYPE)->buffer($contents);

        if (FileTypes::runsInBrowser($mime)) {
            throw ValidationException::withMessages(['file' => Value::string(__('lynx-media::validation.content'))]);
        }

        return $mime;
    }

    /**
     * @return array{0: string, 1: string} contents and file name
     */
    private function contents(Input $input, int $maxBytes): array
    {
        $name = Value::string($input->get('filename'));

        if ($input->string('url') !== null) {
            [$contents, $urlName] = $this->remote->download($input->string('url'), $maxBytes);

            return [$contents, $name !== '' ? $name : $urlName];
        }

        $decoded = base64_decode(Value::string($input->get('base64')), true);

        if ($decoded === false || $decoded === '' || $name === '') {
            throw ValidationException::withMessages(['base64' => Value::string(__('lynx-media::validation.source'))]);
        }

        return [$decoded, $name];
    }

    /**
     * The extension to store a picture under, read from its own header before anything decodes it:
     * ImageMagick picks a decoder from the content, so SVG, MVG or PostScript named "x.png" would
     * reach it. Only the raster types below pass; one whose name gives the wrong extension is
     * stored under its real one, when the field allows that.
     *
     * @param  list<string>  $allowed
     */
    private function imageExtension(string $contents, string $extension, array $allowed): string
    {
        $declared = @getimagesizefromstring($contents);
        $real = $declared === false ? [] : (self::IMAGE_TYPES[$declared[2]] ?? []);
        $usable = array_values(array_intersect($real, $allowed));

        if ($usable === []) {
            throw ValidationException::withMessages(['file' => Value::string(__('lynx-media::validation.unreadable'))]);
        }

        return in_array($extension, $usable, true) ? $extension : $usable[0];
    }

    /**
     * Checks an image's size and scales it down to the field's maximum.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function image(string $contents, array $settings): array
    {
        // A small file can declare a huge canvas; refuse it from its header, before decoding it.
        // Data that is no image makes getimagesizefromstring warn; the decoder below reports it.
        $declared = @getimagesizefromstring($contents);

        if ($declared !== false && $declared[0] * $declared[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['file' => Value::string(__('lynx-media::validation.pixels', ['width' => $declared[0], 'height' => $declared[1]]))]);
        }

        try {
            $image = Image::fromBytes($contents)->orient();
            [$width, $height] = [$image->width(), $image->height()];
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => Value::string(__('lynx-media::validation.unreadable'))]);
        }

        if ($width < Value::int($settings['min_width'] ?? 0) || $height < Value::int($settings['min_height'] ?? 0)) {
            throw ValidationException::withMessages(['file' => Value::string(__('lynx-media::validation.too_small', ['width' => Value::int($settings['min_width'] ?? 0), 'height' => Value::int($settings['min_height'] ?? 0)]))]);
        }

        [$maxWidth, $maxHeight] = ImageLimits::maxSides($settings);

        if ($width > $maxWidth || $height > $maxHeight) {
            $scale = min($maxWidth / $width, $maxHeight / $height);
            [$width, $height] = [(int) round($width * $scale), (int) round($height * $scale)];
            $image = Image::fromBytes($contents)->orient()->resize(max(1, $width), max(1, $height));
            $contents = $image->toBytes();
        }

        return ['contents' => $contents, 'mime' => $image->mimeType(), 'width' => $width, 'height' => $height, 'focus' => ['x' => 50, 'y' => 50, 'zoom' => 0]];
    }
}
