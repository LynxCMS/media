<?php

declare(strict_types=1);

namespace LynxCms\Media\Values;

use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\Captions;
use LynxCms\Media\Fields\VideosType;
use LynxCms\Media\Library\LibraryFallback;
use LynxCms\Media\Library\LibraryRows;
use LynxCms\Media\MediaPaths;

/**
 * A video of a page as templates read it (ADR-0167): a file with a poster (a media library image
 * or a frame of the video) and captions per language, its own or, where it has none, its library
 * file's. <x-lynx-video> shows it.
 *
 * @api
 */
class Pagevideo extends Pagefile
{
    /** The poster, a library image or a frame of the video, with its sizes; null without one. */
    public function poster(): ?Pageimage
    {
        // The page's own poster, or the library file's (ADR-0167): details() puts it under the page's.
        $file = Value::string($this->details()['poster'] ?? '');

        if (VideosType::isFrame($this->values)) {
            return new Pageimage($this->key.'-poster', ['file' => $file, 'width' => Value::int($this->values['poster_width'] ?? 0), 'height' => Value::int($this->values['poster_height'] ?? 0), 'private' => $this->isPrivate()]);
        }

        $row = $file === '' ? null : app(LibraryRows::class)->findByPath(app(MediaPaths::class)->diskName(false), $file);

        if ($row === null) {
            return null;
        }

        $library = app(LibraryFallback::class);
        $library->load([$file]);

        return new Pageimage($this->key.'-poster', ['file' => $file, 'width' => Value::int($row->width ?? 0), 'height' => Value::int($row->height ?? 0)], [], $library->details($file));
    }

    /**
     * The captions, a WebVTT file for each language that has one, by the language's code.
     *
     * @return array<string, Pagefile>
     */
    public function captions(): array
    {
        // The page's own captions follow its field's disk; the library file's are public (ADR-0167).
        $own = Captions::of($this->values);
        $private = $this->isPrivate();

        return array_map(fn (string $file): Pagefile => new Pagefile($this->key.'-captions', ['file' => $file, 'mime' => Captions::MIME, 'private' => $private && in_array($file, $own, true)]), Captions::of($this->details()));
    }

    /** Whether the video has captions in any language, its own or its library file's. */
    public function hasCaptions(): bool
    {
        return Captions::of($this->details()) !== [];
    }
}
