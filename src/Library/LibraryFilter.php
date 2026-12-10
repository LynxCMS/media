<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

/**
 * What the library screen lists: a folder (null for the Main library), or with a search every
 * folder; a type (TYPES); with isUnused only files no page uses; and with isMissingAlt only
 * images without alt text (AltTexts). Extensions, for Choose from library, keep the files a media
 * field takes.
 *
 * @internal
 */
final readonly class LibraryFilter
{
    /** Types the screen filters by; "documents" is every file of none of the others. */
    public const array TYPES = ['images', 'video', 'audio', 'documents'];

    /**
     * @param  list<string>  $extensions  lower case; none for every file
     */
    public function __construct(
        public ?int $folder = null,
        public string $search = '',
        public string $type = '',
        public bool $isUnused = false,
        public bool $isMissingAlt = false,
        public array $extensions = [],
    ) {}
}
