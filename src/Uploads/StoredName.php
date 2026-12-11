<?php

declare(strict_types=1);

namespace LynxCms\Media\Uploads;

use Illuminate\Support\Str;

/**
 * The names of every uploaded file, for pages and the library alike. The stored name is a slug of
 * the uploaded name plus random characters, so no address can be guessed; the uploaded name is
 * kept apart, to show.
 *
 * @internal
 */
final class StoredName
{
    /**
     * Random characters at the end of a stored name. Public files are on the web server's disk,
     * served without asking Lynx, so the name is what keeps a file no one was given the address
     * of (an unpublished page's, an embargoed upload in the library) from being guessed:
     * 16 of [a-z0-9] is about 82 bits.
     */
    public const int SUFFIX_LENGTH = 16;

    /** Longest name kept to show, as the library's name column holds it. */
    private const int MAX_SHOWN = 255;

    /** "42/harbor-at-dawn-{16 random}.jpg" in the folder given, for "Harbor at Dawn.JPG". */
    public static function in(string $folder, string $uploaded, string $extension): string
    {
        $slug = Str::slug(pathinfo(self::shown($uploaded), PATHINFO_FILENAME)) ?: 'file';

        return $folder.'/'.$slug.'-'.Str::lower(Str::random(self::SUFFIX_LENGTH)).'.'.strtolower($extension);
    }

    /** The uploaded name to show: its base name, without control characters, at most 255 characters. */
    public static function shown(string $uploaded): string
    {
        $name = basename(str_replace('\\', '/', (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $uploaded)));

        return mb_substr(trim($name), 0, self::MAX_SHOWN);
    }
}
