<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin\Livewire\Concerns;

use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use LynxCms\Admin\AdminAccess;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Actions\StoreMedia;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\Fields\VideosType;
use LynxCms\Media\Library\LibraryChoice;

/**
 * A videos field's poster and captions in the page editor (ADR-0167): the poster is a library
 * image, chosen in the picker or uploaded to the library, or a frame captured in the player and
 * stored for the page; captions are WebVTT files uploaded for the page, one per language. The page's value changes when the editor saves.
 *
 * @internal
 */
trait EditsVideos
{
    /** The video whose poster the picker or an upload sets, by item key. */
    public ?string $posterFor = null;

    /** A poster picked in the file input, stored in the library at once. */
    public ?TemporaryUploadedFile $posterUpload = null;

    /** @var array<string, array<string, TemporaryUploadedFile|null>> captions picked in a file input: item key => language code => file */
    public array $captionUploads = [];

    /** @var array<string, TemporaryUploadedFile|null> frames captured in the player (lynxVideoFrame): item key => JPEG */
    public array $frameUploads = [];

    /** Opens the picker for a video's poster. */
    public function pickPoster(string $key): void
    {
        abort_if($this->disabled || $this->pageId === null, 403);
        $this->posterFor = $key;
        $this->dispatch('open-dialog-'.$this->posterDialog());
    }

    /**
     * Sets the first chosen file as the poster, when it is a library image the editor may see.
     *
     * @param  array<array-key, mixed>  $ids
     */
    public function choosePoster(array $ids): void
    {
        abort_if($this->disabled || $this->pageId === null, 403);
        $entries = app(LibraryChoice::class)->entries(app(AdminAccess::class)->actor(), array_slice(Value::ints($ids), 0, 1), app(ImagesType::class), []);
        $this->setPoster(Value::string(Value::map($entries[0] ?? [])['file'] ?? ''));
        $this->dispatch('close-dialog-'.$this->posterDialog());
    }

    /** Livewire hook: stores the picked poster in the library, as an upload on the Media library screen does. */
    public function updatedPosterUpload(): void
    {
        abort_if($this->disabled || $this->pageId === null || ! $this->posterUpload instanceof TemporaryUploadedFile, 403);

        try {
            $values = lynx()->run(StoreMedia::class, ['base64' => base64_encode((string) $this->posterUpload->get()), 'filename' => $this->posterUpload->getClientOriginalName()])->value;
            $this->setPoster(Value::string(Value::map($values)['file'] ?? ''));
            $this->dispatch('close-dialog-'.$this->posterDialog());
        } catch (ValidationException $exception) {
            $this->addError('posterUpload', Value::string(collect($exception->errors())->flatten()->first()));
        }

        $this->posterUpload = null;
    }

    public function removePoster(int $index): void
    {
        abort_if($this->disabled, 403);

        if (isset($this->items[$index])) {
            $this->items[$index] = ['poster' => '', 'poster_width' => null, 'poster_height' => null] + $this->items[$index];
        }
    }

    /**
     * Livewire hook: stores a frame captured in the player for the page, named after its video,
     * and sets it as the video's poster with its size.
     */
    public function updatedFrameUploads(mixed $value, string $key): void
    {
        abort_if($this->disabled || $this->pageId === null, 403);
        $upload = $this->frameUploads[$key] ?? null;
        $index = $this->indexOf($key);
        $this->frameUploads = [];

        if (! $upload instanceof TemporaryUploadedFile || $index === null) {
            return;
        }

        try {
            $name = pathinfo(Value::string($this->items[$index]['name'] ?? ''), PATHINFO_FILENAME) ?: 'video';
            $values = Value::map(lynx()->run(StoreMedia::class, ['page' => $this->pageId, 'field' => $this->field, 'base64' => base64_encode((string) $upload->get()), 'filename' => "{$name}-poster.".VideosType::FRAME_EXTENSION])->value);
            $this->items[$index] = ['poster' => Value::string($values['file'] ?? ''), 'poster_frame' => true, 'poster_width' => Value::nullableInt($values['width'] ?? null), 'poster_height' => Value::nullableInt($values['height'] ?? null)] + $this->items[$index];
            $this->dispatch('close-dialog-'.$this->zoomDialog());
        } catch (ValidationException $exception) {
            $this->addError("frameUploads.{$key}", Value::string(collect($exception->errors())->flatten()->first()));
        }
    }

    /** The field's viewer dialog id (media-field view), lower case as HTML keeps event listener names. */
    public function zoomDialog(): string
    {
        return 'media-zoom-'.strtolower(Value::string($this->getId()));
    }

    /** Livewire hook: stores picked captions for the page and sets them for the video's language. */
    public function updatedCaptionUploads(mixed $value, string $path): void
    {
        abort_if($this->disabled || $this->pageId === null, 403);
        [$key, $language] = array_pad(explode('.', $path, 2), 2, '');
        $upload = $this->captionUploads[$key][$language] ?? null;
        $index = $this->indexOf($key);

        if ($upload instanceof TemporaryUploadedFile && $index !== null && lynx()->languages->find($language) !== null) {
            try {
                $values = lynx()->run(StoreMedia::class, ['page' => $this->pageId, 'field' => $this->field, 'base64' => base64_encode((string) $upload->get()), 'filename' => $upload->getClientOriginalName()])->value;
                $this->items[$index]['captions'] = [$language => Value::string(Value::map($values)['file'] ?? '')] + Value::map($this->items[$index]['captions'] ?? []);
            } catch (ValidationException $exception) {
                $this->addError("captionUploads.{$key}.{$language}", Value::string(collect($exception->errors())->flatten()->first()));
            }
        }

        $this->captionUploads = [];
    }

    public function removeCaptions(int $index, string $language): void
    {
        abort_if($this->disabled, 403);

        $captions = Value::map($this->items[$index]['captions'] ?? []);

        if (isset($this->items[$index]) && array_key_exists($language, $captions)) {
            $this->items[$index]['captions'] = [$language => ''] + $captions;
        }
    }

    /** The poster picker's dialog id, lower case as HTML keeps event listener names. */
    public function posterDialog(): string
    {
        return 'media-poster-'.strtolower(Value::string($this->getId()));
    }

    private function setPoster(string $file): void
    {
        $index = $this->posterFor === null ? null : $this->indexOf($this->posterFor);

        if ($file !== '' && $index !== null) {
            // A library image: drop a frame's flag and size left from an earlier poster.
            $this->items[$index] = ['poster' => $file] + array_diff_key($this->items[$index], array_flip(['poster_frame', 'poster_width', 'poster_height']));
            $this->posterFor = null;
        }
    }

    private function indexOf(string $key): ?int
    {
        foreach ($this->items as $index => $item) {
            if (($item['key'] ?? null) === $key) {
                return $index;
            }
        }

        return null;
    }
}
