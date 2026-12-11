<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin;

use LynxCms\Admin\Editor\Converters\ItemsConverter;
use LynxCms\Admin\Editor\FormConverter;
use LynxCms\Admin\Editor\PreparesDisplay;
use LynxCms\Core\Models\Field;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\AudioType;
use LynxCms\Media\Fields\VideosType;

/**
 * Media field values in the editor (ADR-0046): one form item per file, its alt text and
 * description per language, its tags as text, and the fields its media field lists (ADR-0160)
 * converted by ItemsConverter as a repeater's are; back to items for pages.save.
 *
 * @internal
 */
final readonly class MediaConverter implements FormConverter, PreparesDisplay
{
    public function __construct(private ItemsConverter $fields) {}

    public function toForm(mixed $value, ?Field $field = null): mixed
    {
        $codes = Value::strings(lynx()->languages->all()->pluck('code')->all());
        $perLanguage = fn (mixed $texts): array => array_map(fn (string $code): string => Value::string(Value::map($texts)[$code] ?? ''), array_combine($codes, $codes));
        $fields = $this->fields->toForm($value, $field);
        $items = [];

        foreach (Value::list($value) as $index => $item) {
            $item = Value::array($item);
            $values = Value::map($item['values'] ?? []);
            $items[] = [
                'key' => Value::string($item['key'] ?? ''),
                'enabled' => (bool) ($item['enabled'] ?? true),
                'file' => Value::string($values['file'] ?? ''),
                'name' => Value::string($values['name'] ?? '') ?: basename(Value::string($values['file'] ?? '')),
                'width' => Value::int($values['width'] ?? 0),
                'height' => Value::int($values['height'] ?? 0),
                'bytes' => Value::int($values['bytes'] ?? 0),
                'mime' => Value::string($values['mime'] ?? ''),
                // Null until an editor sets one: a library file's own focus point applies (ADR-0162).
                'focus' => is_array($values['focus'] ?? null) ? Value::map($values['focus']) : null,
                'tags' => implode(', ', Value::strings($values['tags'] ?? [])),
                'language' => Value::string($values['language'] ?? ''),
                'alt' => $perLanguage($values['alt'] ?? []),
                // Null until an editor sets it: a library file's own setting applies (ADR-0162).
                'decorative' => ($values['decorative'] ?? null) === null ? null : (bool) $values['decorative'],
                'description' => $perLanguage($values['description'] ?? []),
                'fields' => Value::map(Value::map(Value::list($fields)[$index] ?? [])['values'] ?? []),
            ] + ($this->isVideos($field) ? [
                // A video's poster and its captions per language (ADR-0167), "" where none.
                'poster' => Value::string($values['poster'] ?? ''),
                // A frame poster's flag and size (ADR-0167); null for a library image, whose row keeps its size.
                'poster_frame' => Value::bool($values['poster_frame'] ?? null) ?: null,
                'poster_width' => Value::nullableInt($values['poster_width'] ?? null),
                'poster_height' => Value::nullableInt($values['poster_height'] ?? null),
                'captions' => $perLanguage($values['captions'] ?? []),
            ] : []) + ($this->isAudio($field) ? [
                // An audio file's transcript per language (ADR-0167), "" where none.
                'transcript' => $perLanguage($values['transcript'] ?? []),
            ] : []);
        }

        return $items;
    }

    public function fromForm(mixed $value, ?Field $field = null): mixed
    {
        $items = [];
        // Every language, null when cleared: pages.save merges items into the stored ones, so a
        // language left out would keep its old text. Empty ones are not stored.
        $texts = fn (mixed $map): ?array => Value::map($map) === [] ? null : array_map(fn (mixed $text): ?string => trim(Value::string($text)) === '' ? null : Value::string($text), Value::map($map));

        foreach (Value::list($value) as $item) {
            $item = Value::array($item);
            $values = array_filter([
                'file' => Value::string($item['file'] ?? ''),
                'name' => Value::string($item['name'] ?? ''),
                'width' => Value::int($item['width'] ?? 0),
                'height' => Value::int($item['height'] ?? 0),
                'bytes' => Value::int($item['bytes'] ?? 0),
                'mime' => Value::string($item['mime'] ?? ''),
            ], fn (mixed $v): bool => ! in_array($v, [[], '', 0], true)) + [
                // Always sent, so clearing it removes the stored one.
                'focus' => Value::map($item['focus'] ?? []) === [] ? null : Value::map($item['focus']),
            ] + array_filter([
                'alt' => $texts($item['alt'] ?? []),
                'description' => $texts($item['description'] ?? []),
            ]) + [
                // Always sent, so clearing them replaces the stored ones; empty ones are not stored.
                'tags' => array_values(array_filter(array_map(trim(...), explode(',', Value::string($item['tags'] ?? ''))))),
                'language' => Value::string($item['language'] ?? ''),
                'decorative' => ($item['decorative'] ?? null) === null ? null : (bool) $item['decorative'],
            ] + ($this->isVideos($field) ? [
                // Always sent, null when cleared, as texts are: pages.save merges items into the stored ones.
                'poster' => Value::string($item['poster'] ?? '') === '' ? null : Value::string($item['poster']),
                'poster_frame' => Value::bool($item['poster_frame'] ?? null) ?: null,
                'poster_width' => Value::nullableInt($item['poster_width'] ?? null),
                'poster_height' => Value::nullableInt($item['poster_height'] ?? null),
                'captions' => $texts($item['captions'] ?? []) ?? [],
            ] : []) + ($this->isAudio($field) ? [
                'transcript' => $texts($item['transcript'] ?? []) ?? [],
            ] : []) + $this->fieldsFromForm($item, $field);
            $items[] = ['key' => Value::string($item['key'] ?? ''), 'enabled' => (bool) ($item['enabled'] ?? true), 'values' => $values];
        }

        return $items;
    }

    /**
     * Every listed field's value, null when cleared: pages.save merges items into the stored ones.
     *
     * @param  array<array-key, mixed>  $item
     * @return array<string, mixed>
     */
    private function fieldsFromForm(array $item, ?Field $field): array
    {
        $converted = Value::list($this->fields->fromForm([['values' => Value::map($item['fields'] ?? [])]], $field));

        return Value::map(Value::map($converted[0] ?? [])['values'] ?? []);
    }

    private function isAudio(?Field $field): bool
    {
        return $field?->fieldType() instanceof AudioType;
    }

    private function isVideos(?Field $field): bool
    {
        return $field?->fieldType() instanceof VideosType;
    }

    public function display(mixed $value): mixed
    {
        $count = count(Value::list($value));

        return $count === 1 ? '1 file' : "{$count} files";
    }
}
