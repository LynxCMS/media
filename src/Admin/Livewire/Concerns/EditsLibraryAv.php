<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin\Livewire\Concerns;

use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Actions\UpdateMedia;
use LynxCms\Media\Library\LibraryFallback;
use LynxCms\Media\MediaPaths;

/**
 * A library video's poster and captions in the library's details dialog (ADR-0167, amended
 * 2026-12-11). Each change is saved at once through media.update, as uploads are.
 *
 * @internal
 */
trait EditsLibraryAv
{
    /** @var array<string, TemporaryUploadedFile|null> captions uploaded for the open video: language code => WebVTT file */
    public array $captionUploads = [];

    /** The poster picker's owner name: its choice comes back as library-chosen-{owner}. */
    public const string POSTER_OWNER = 'media-details-poster';

    /** Whether the poster picker is open: it is drawn only then. */
    public bool $isPickingPoster = false;

    /** Opens the picker for the video's poster. */
    public function pickPoster(): void
    {
        $this->isPickingPoster = true;
        $this->dispatch('open-dialog-media-details-poster');
    }

    /** @param  array<array-key, mixed>  $ids  the picker's choice; the first is the poster */
    #[On('library-chosen-'.self::POSTER_OWNER)]
    public function choosePoster(array $ids): void
    {
        $this->isPickingPoster = false;
        $this->dispatch('close-dialog-media-details-poster');
        $this->runAv(['poster' => Value::ints($ids)[0] ?? null], 'poster');
    }

    public function removePoster(): void
    {
        $this->runAv(['poster' => null], 'poster');
    }

    /** Livewire hook: stores the captions uploaded for a language. */
    public function updatedCaptionUploads(mixed $value, string $language): void
    {
        $upload = $this->captionUploads[$language] ?? null;
        $this->captionUploads = [];

        if ($upload instanceof TemporaryUploadedFile) {
            $this->runAv(['captions' => [$language => (string) $upload->get()]], "captionUploads.{$language}");
        }
    }

    public function removeCaptions(string $language): void
    {
        $this->runAv(['captions' => [$language => null]], "captionUploads.{$language}");
    }

    /**
     * The open video's poster and captions, for the view.
     *
     * @return array{poster: ?string, captions: array<string, string>}
     */
    private function avDetails(string $file): array
    {
        $library = app(LibraryFallback::class);
        $library->load([$file]);
        $details = $library->details($file);
        $poster = Value::map($details['poster'] ?? []);

        return [
            'poster' => ($poster['file'] ?? null) === null ? null : app(MediaPaths::class)->url(Value::string($poster['file'])),
            'captions' => array_map(fn (mixed $file): string => basename(Value::string($file)), Value::map($details['captions'] ?? [])),
        ];
    }

    /** @param  array<string, mixed>  $input */
    private function runAv(array $input, string $errorKey): void
    {
        $this->resetErrorBag($errorKey);

        if ($this->mediaId === null) {
            return;
        }

        try {
            lynx()->run(UpdateMedia::class, ['id' => $this->mediaId] + $input);
            $this->notify(__('lynx-media::admin.library.saved'));
            $this->dispatch('media-changed');
        } catch (ValidationException $exception) {
            $this->addError($errorKey, Value::string(collect($exception->errors())->flatten()->first()));
        }
    }
}
