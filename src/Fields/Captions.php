<?php

declare(strict_types=1);

namespace LynxCms\Media\Fields;

use Illuminate\Validation\ValidationException;
use LynxCms\Core\Support\Value;

/**
 * A video's captions (ADR-0167): WebVTT files, one per language, stored in the page's folder.
 *
 * @internal
 */
final class Captions
{
    public const string EXTENSION = 'vtt';

    public const string MIME = 'text/vtt';

    /** The signature every WebVTT file starts with, after an optional byte order mark. */
    private const string SIGNATURE = '/^(?:\xEF\xBB\xBF)?WEBVTT(?:[ \t\r\n]|$)/D';

    /** The contents, when they are WebVTT; refused otherwise, whatever the file is called. */
    public static function checked(string $contents): string
    {
        return preg_match(self::SIGNATURE, $contents) === 1
            ? $contents
            : throw ValidationException::withMessages(['file' => Value::string(__('lynx-media::validation.captions'))]);
    }

    /**
     * The captions a file's values hold, by language code; anything else left out.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     */
    public static function of(array $values): array
    {
        return array_filter(Value::map($values['captions'] ?? []), fn (mixed $file, int|string $language): bool => is_string($file) && $file !== '' && is_string($language), ARRAY_FILTER_USE_BOTH);
    }
}
