<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin\Livewire\Concerns;

use Illuminate\Support\Str;
use LynxCms\Admin\AdminAccess;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Admin\MediaConverter;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\Library\LibraryChoice;

/**
 * A media field's Choose from library (ADR-0162, ADR-0163): opens the picker for the open
 * language's files or the shared ones, and adds the files it hands back, from their rows, up to
 * the field's maximum.
 *
 * @internal
 */
trait ChoosesFromLibrary
{
    /** The group the picker adds to: "language" (the open tab's or the field's files), "shared", or null while closed. */
    public ?string $picking = null;

    /** Opens the picker for a group of the field's files. */
    public function pick(string $group): void
    {
        abort_if($this->disabled || $this->pageId === null, 403);
        $this->picking = $group === 'shared' ? 'shared' : 'language';
        $this->dispatch('open-dialog-'.$this->pickerDialog());
    }

    /**
     * Adds the chosen files the editor may see and the field takes.
     *
     * @param  array<array-key, mixed>  $ids
     */
    public function chooseFromLibrary(array $ids): void
    {
        abort_if($this->disabled || $this->pageId === null, 403);
        $definition = lynx()->fields->get($this->field);
        $type = $definition->fieldType();
        $language = $this->picking === 'shared' || $this->language === '' ? null : $this->language;
        $entries = $type instanceof MediaFieldType ? app(LibraryChoice::class)->entries(app(AdminAccess::class)->actor(), Value::ints($ids), $type, $definition->config()) : [];
        $room = $this->room(Value::int($definition->config()['max_files'] ?? 0), $language);

        foreach ($room === null ? $entries : array_slice($entries, 0, $room) as $values) {
            $values += $language === null ? [] : ['language' => $language];
            $this->items[] = Value::map(Value::list(app(MediaConverter::class)->toForm([['key' => (string) Str::ulid(), 'values' => $values]], $definition))[0] ?? []);
        }

        $this->picking = null;
        $this->dispatch('close-dialog-'.$this->pickerDialog());
    }

    /** The picker's dialog id, lower case as HTML keeps event listener names. */
    public function pickerDialog(): string
    {
        return 'media-picker-'.strtolower(Value::string($this->getId()));
    }

    /** @return array<string, string> */
    protected function getListeners(): array
    {
        $id = Value::string($this->getId());

        // A videos field's poster picker hands its choice to choosePoster() (EditsVideos).
        return ['library-chosen-'.$id => 'chooseFromLibrary', 'library-chosen-poster-'.$id => 'choosePoster'];
    }

    /** How many more files the group takes; null for any number. max_files counts per language. */
    private function room(int $max, ?string $language): ?int
    {
        if ($max === 0) {
            return null;
        }

        $perLanguage = MediaFieldType::isPerLanguage(lynx()->fields->get($this->field)->config());
        $count = count(array_filter($this->items, fn (array $item): bool => ! $perLanguage || Value::string($item['language'] ?? '') === ($language ?? '')));

        return max(0, $max - $count);
    }
}
