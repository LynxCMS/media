<?php

declare(strict_types=1);

namespace LynxCms\Media\Fields;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use LynxCms\Core\Support\Value;

/**
 * The settings of an images or files field: how many files, which types and sizes, tags, privacy
 * (ADR-0077), a file per language (ADR-0150) and the fields each file has (ADR-0160).
 *
 * @internal
 */
trait MediaFieldSettings
{
    /** Extensions allowed when the field does not say. */
    abstract protected function defaultExtensions(): string;

    public function settingsSchema(JsonSchema $schema): array
    {
        return [
            'max_files' => $schema->integer()->description('Most files (0 = no limit; 1 makes templates read a single file).'),
            'extensions' => $schema->string()->description('Allowed extensions, space separated. Default "'.$this->defaultExtensions().'".'),
            'max_kb' => $schema->integer()->description('Largest upload in kilobytes. Default 10240.'),
            'tags' => $schema->array()->items($schema->string())->description('Tags editors may choose; empty allows any tag.'),
            'private' => $schema->boolean()->description('Keep the files private: stored off the public disk and served only to visitors who may open the page. Switching moves existing files.'),
            'per_language' => $schema->boolean()->description('A file per language: each file has a language (or none for every language), and templates read the current language\'s files with fallback (ADR-0150). max_files counts per language.'),
            'fields' => $schema->array()->description('Fields each file has besides its own values (ADR-0160), as a repeater lists its fields: {"name", "required", "label", "description", "notes", "width"}. Templates read them on the file: $image->copyright.'),
        ];
    }

    public function settingsRules(): array
    {
        return [
            'max_files' => ['sometimes', 'integer', 'min:0'],
            'extensions' => ['sometimes', 'string', 'regex:/^[a-z0-9 ]+$/D', FileTypes::rule()],
            'max_kb' => ['sometimes', 'integer', 'min:1'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:64'],
            'private' => ['sometimes', 'boolean'],
            'per_language' => ['sometimes', 'boolean'],
        ] + FileFields::rules();
    }

    /**
     * Whether the field's files are private (ADR-0077).
     *
     * @param  array<string, mixed>  $settings
     */
    public static function isPrivate(array $settings): bool
    {
        return (bool) ($settings['private'] ?? false);
    }

    /**
     * Whether each file has a language (ADR-0150).
     *
     * @param  array<string, mixed>  $settings
     */
    public static function isPerLanguage(array $settings): bool
    {
        return (bool) ($settings['per_language'] ?? false);
    }

    /**
     * The extensions the field allows, never one of FileTypes::NEVER, even if an older setting
     * lists it.
     *
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    public function extensions(array $settings): array
    {
        return FileTypes::allowed(array_values(array_filter(explode(' ', Value::string($settings['extensions'] ?? '', $this->defaultExtensions()) ?: $this->defaultExtensions()))));
    }

    /**
     * The extensions media.store takes for the field: its own, and for a videos field captions
     * (ADR-0167), which are never a file of the field themselves.
     *
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    public function uploadExtensions(array $settings): array
    {
        return $this->extensions($settings);
    }

    /**
     * The upload extensions checked and scaled as pictures: an images field's, a video's frames.
     *
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    public function imageExtensions(array $settings): array
    {
        return [];
    }
}
