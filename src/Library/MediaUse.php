<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use LynxCms\Core\Support\Value;

/**
 * One media item a page's value holds: the file, the field whose table holds it (the media
 * field, or the repeater or matrix it sits in), the item's key and the file's language.
 *
 * @internal
 */
final readonly class MediaUse
{
    /**
     * @param  array<string, mixed>  $facts  bytes, mime, width and height as the value stores them
     */
    public function __construct(
        public int $pageId,
        public string $file,
        public int $fieldId,
        public string $itemKey,
        public ?int $languageId,
        public bool $isPrivate,
        public array $facts,
    ) {}

    /** What tells one usage row from another of the same page. */
    /** Whether the file belongs in the library (ADR-0166): by its stored type, else its extension. */
    public function isMedia(): bool
    {
        $mime = Value::string($this->facts['mime'] ?? '');

        return $mime !== '' ? LibraryTypes::isMedia($mime) : LibraryTypes::isMediaExtension(pathinfo($this->file, PATHINFO_EXTENSION));
    }

    public function key(int $mediaId): string
    {
        return implode('|', [$mediaId, $this->pageId, $this->fieldId, $this->itemKey, $this->languageId ?? '']);
    }
}
