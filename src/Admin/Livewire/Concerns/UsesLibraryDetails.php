<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin\Livewire\Concerns;

use LynxCms\Admin\Editor\LocalizedForm;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Library\LibraryFallback;
use LynxCms\Media\MediaPaths;

/**
 * A media field's view of the library files it holds (ADR-0162): what each reads from its row
 * while the page leaves it empty, and the page's own focus point and Decorative switch, which win
 * over the row's until the editor goes back to it.
 *
 * @internal
 */
trait UsesLibraryDetails
{
    /** Drops the file's own focus point, so a library file's applies. */
    public function inheritFocus(int $index): void
    {
        if (isset($this->items[$index]) && ! $this->disabled) {
            $this->items[$index]['focus'] = null;
        }
    }

    /** Drops the file's own Decorative choice, so a library file's applies. */
    public function inheritDecorative(int $index): void
    {
        if (isset($this->items[$index]) && ! $this->disabled) {
            $this->items[$index]['decorative'] = null;
        }
    }

    /** Sets the file's own Decorative choice to the opposite of what it shows now. */
    public function toggleDecorative(int $index): void
    {
        if (! isset($this->items[$index]) || $this->disabled) {
            return;
        }

        $own = $this->items[$index]['decorative'] ?? null;
        $shown = $own ?? ($this->libraryDetails()[Value::string($this->items[$index]['file'] ?? '')]['decorative'] ?? false);
        $this->items[$index]['decorative'] = ! $shown;
    }

    /**
     * What each library file the field holds reads from its row while the page leaves it empty
     * (ADR-0162): its focus point and Decorative switch, and its alt text, description and transcript
     * per language, as placeholders; a video's poster address and its captions' names by language (ADR-0167).
     *
     * @return array<string, array{focus: array<string, mixed>, decorative: bool, alt: array<string, string>, description: array<string, string>, transcript: array<string, string>, poster: ?string, captions: array<string, string>}> file => details
     */
    private function libraryDetails(): array
    {
        $files = array_map(fn (array $item): string => Value::string($item['file'] ?? ''), $this->items);
        $library = app(LibraryFallback::class);
        $library->load($files);
        $details = [];

        foreach ($files as $file) {
            $row = $library->details($file);

            if ($row !== []) {
                $details[$file] = [
                    'focus' => Value::map($row['focus'] ?? ['x' => 50, 'y' => 50, 'zoom' => 0]),
                    'decorative' => (bool) ($row['decorative'] ?? false),
                    'alt' => $this->placeholders(Value::map($row['alt'] ?? [])),
                    'description' => $this->placeholders(Value::map($row['description'] ?? [])),
                    'transcript' => $this->placeholders(Value::map($row['transcript'] ?? [])),
                    'poster' => is_array($row['poster'] ?? null) ? app(MediaPaths::class)->url(Value::string($row['poster']['file'] ?? '')) : null,
                    'captions' => array_map(fn (mixed $file): string => basename(Value::string($file)), Value::map($row['captions'] ?? [])),
                ];
            }
        }

        return $details;
    }

    /**
     * A row's text for each editor language: its own, or the default language's.
     *
     * @param  array<string, mixed>  $texts  language code => text
     * @return array<string, string>
     */
    private function placeholders(array $texts): array
    {
        $languages = array_column(LocalizedForm::languages(), 'code');
        $default = Value::string($texts[$languages[0] ?? ''] ?? '');

        return array_combine($languages, array_map(fn (string $code): string => Value::string($texts[$code] ?? '') ?: $default, $languages));
    }
}
