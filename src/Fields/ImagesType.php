<?php

declare(strict_types=1);

namespace LynxCms\Media\Fields;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use LynxCms\Contracts\Fields\Comparison;
use LynxCms\Core\Fields\Items\ItemProperty;
use LynxCms\Core\Fields\Items\Subfield;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Values\Pageimage;

/**
 * Images of a page (ADR-0046): dimensions, a focus point that crops keep in view, alt text and a
 * description per language, a decorative switch (ADR-0160) and tags. Templates resize them lazily: $image->size(800, 600), ->resize(400), ->webp().
 *
 * @internal
 */
final class ImagesType extends MediaFieldType
{
    public static function name(): string
    {
        return 'images';
    }

    public static function description(): string
    {
        return 'Images that belong to the page, sortable, each with a focus point, a description and tags. Descriptions are per language. Upload with media.store, then save the returned entries. Setting "max_files": 1 makes it a single image.';
    }

    public function settingsSchema(JsonSchema $schema): array
    {
        return parent::settingsSchema($schema) + [
            'min_width' => $schema->integer()->description('Smallest width accepted, in pixels.'),
            'min_height' => $schema->integer()->description('Smallest height accepted, in pixels.'),
            'max_width' => $schema->integer()->description('Wider uploads are scaled down to this width. Default 2560.'),
            'max_height' => $schema->integer()->description('Taller uploads are scaled down to this height. Default 2560.'),
        ];
    }

    public function settingsRules(): array
    {
        return parent::settingsRules() + [
            'min_width' => ['sometimes', 'integer', 'min:0'],
            'min_height' => ['sometimes', 'integer', 'min:0'],
            'max_width' => ['sometimes', 'integer', 'min:1'],
            'max_height' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function imageExtensions(array $settings): array
    {
        return $this->extensions($settings);
    }

    protected function defaultExtensions(): string
    {
        return 'jpg jpeg png webp gif avif';
    }

    /** Files' properties, each image's size ("hero.width>=1200") and its alt text (ADR-0160). */
    public function itemProperties(): array
    {
        return parent::itemProperties() + [
            'width' => new ItemProperty(Comparison::Integer),
            'height' => new ItemProperty(Comparison::Integer),
            'alt' => new ItemProperty(Comparison::Text, isTranslatable: true),
        ];
    }

    protected function details(array $values, string $key, array &$errors, array $settings): array
    {
        $focus = Value::map($values['focus'] ?? []);

        return [
            'alt' => MediaItemChecks::descriptions($values['alt'] ?? null, "{$key}.alt", $errors),
            // Only an editor's own choice is stored, on or off: without one, a library file's applies (ADR-0162).
            'decorative' => ($values['decorative'] ?? null) === null ? null : (bool) $values['decorative'],
            'width' => Value::int($values['width'] ?? 0),
            'height' => Value::int($values['height'] ?? 0),
            // Only an editor's own focus point is stored: without one, a library file's applies (ADR-0162).
            'focus' => $focus === [] ? null : [
                'x' => $this->percent($focus['x'] ?? 50),
                'y' => $this->percent($focus['y'] ?? 50),
                'zoom' => $this->percent($focus['zoom'] ?? 0),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, Subfield>  $subfields
     * @param  array<string, mixed>  $library  a library file's details (LibraryFallback)
     */
    protected function file(string $key, array $values, array $subfields, array $library = []): Pageimage
    {
        return new Pageimage($key, $values, $subfields, $library);
    }

    private function percent(mixed $value): int
    {
        return max(0, min(100, (int) round(is_numeric($value) ? (float) $value : 50)));
    }

    protected function fileClass(): string
    {
        return Pageimage::class;
    }
}
