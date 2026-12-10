<?php

declare(strict_types=1);

namespace LynxCms\Media;

/**
 * The media library's tables (ADR-0161).
 *
 * @internal
 */
final class MediaTables
{
    /** One row per public file, unique by disk and path (ADR-0165). */
    public const string MEDIA = 'lynx_media';

    /** A library file's alt text and description per language. */
    public const string TEXTS = 'lynx_media_texts';

    public const string FOLDERS = 'lynx_media_folders';

    /** Which pages' values hold a file: one row per field, item and language. */
    public const string USAGES = 'lynx_media_usages';
}
