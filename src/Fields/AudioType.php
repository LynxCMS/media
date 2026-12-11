<?php

declare(strict_types=1);

namespace LynxCms\Media\Fields;

use LynxCms\Core\Fields\Items\Subfield;
use LynxCms\Media\Values\Pageaudio;

/**
 * Audio files of a page (ADR-0167): each with a transcript per language, besides a description per
 * language and tags. Templates show them with <x-lynx-audio>.
 *
 * @internal
 */
final class AudioType extends MediaFieldType
{
    /** Longest transcript kept per language, in characters: about four hours of speech. */
    public const int TRANSCRIPT_LENGTH = 200_000;

    public static function name(): string
    {
        return 'audio';
    }

    public static function description(): string
    {
        return 'Audio files that belong to the page (podcasts, recordings), sortable, each with a transcript per language ("transcript": {"en": "plain text"}, blank lines between paragraphs) and a description and tags. Upload with media.store, then save the returned entries.';
    }

    protected function defaultExtensions(): string
    {
        return 'mp3 m4a wav ogg';
    }

    protected function details(array $values, string $key, array &$errors, array $settings): array
    {
        return ['transcript' => MediaItemChecks::texts($values['transcript'] ?? null, "{$key}.transcript", $errors, self::TRANSCRIPT_LENGTH)];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, Subfield>  $subfields
     * @param  array<string, mixed>  $library  a library file's details (LibraryFallback)
     */
    protected function file(string $key, array $values, array $subfields, array $library = []): Pageaudio
    {
        return new Pageaudio($key, $values, $subfields, $library);
    }

    protected function fileClass(): string
    {
        return Pageaudio::class;
    }
}
