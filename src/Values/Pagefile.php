<?php

declare(strict_types=1);

namespace LynxCms\Media\Values;

use DateTimeInterface;
use LynxCms\Core\Fields\Items\Subfield;
use LynxCms\Core\Pages\Items\Item;
use LynxCms\Core\Support\LocalizedText;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Library\LibraryFallback;
use LynxCms\Media\MediaPaths;
use Stringable;

/**
 * A file of a page as templates read it (ADR-0046): its URL, name, size, description in the current
 * language (with fallback) and tags, and the fields its media field lists for each file (ADR-0160),
 * read like a repeater item's: $file->copyright.
 *
 * @api
 */
class Pagefile implements Stringable
{
    /**
     * @param  array<string, mixed>  $values  the stored item values: file, bytes, mime, tags, description...
     * @param  array<string, Subfield>  $subfields  name => the fields each file of its media field has
     * @param  array<string, mixed>  $library  a library file's details on its row, read under the page's own (ADR-0162)
     */
    public function __construct(protected readonly string $key, protected readonly array $values, protected readonly array $subfields = [], protected readonly array $library = []) {}

    public function key(): string
    {
        return $this->key;
    }

    /** The stored name, "{page id}/{file}" or "library/{id}/{file}". */
    public function file(): string
    {
        return Value::string($this->values['file'] ?? '');
    }

    public function url(): string
    {
        return app(MediaPaths::class)->url($this->file(), $this->isPrivate());
    }

    /**
     * A signed link that downloads the file until $expires, whoever holds it: the page's access
     * rules are not asked. For handing a private file to one visitor, such as a gated download.
     */
    public function temporaryUrl(DateTimeInterface $expires): string
    {
        return app(MediaPaths::class)->temporaryUrl($this->file(), $this->isPrivate(), $expires);
    }

    /** Whether the file belongs to a private field, served through Lynx's route (ADR-0077). */
    public function isPrivate(): bool
    {
        return (bool) ($this->values['private'] ?? false);
    }

    /** The name the file was uploaded with, or its stored name for a file saved before Lynx kept it. */
    public function name(): string
    {
        return Value::string($this->values['name'] ?? '') ?: basename($this->file());
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->file(), PATHINFO_EXTENSION));
    }

    public function bytes(): int
    {
        return Value::int($this->values['bytes'] ?? 0);
    }

    public function mime(): string
    {
        return Value::string($this->values['mime'] ?? '');
    }

    /** The language the file is for (a field with a file per language, ADR-0150), or null for every language. */
    public function language(): ?string
    {
        $language = $this->values['language'] ?? null;

        return is_string($language) && $language !== '' ? $language : null;
    }

    public function description(): string
    {
        return LocalizedText::from($this->details()['description'] ?? [])->in();
    }

    /** @return list<string> */
    public function tags(): array
    {
        return Value::strings($this->details()['tags'] ?? []);
    }

    public function hasTag(string $tag): bool
    {
        return in_array($tag, $this->tags(), true);
    }

    /**
     * A field's value for this file (ADR-0160), in the current language with fallback, presented
     * as the field presents it (a page for a page field); null for a field the media field doesn't list.
     */
    public function get(string $name): mixed
    {
        return isset($this->subfields[$name]) ? new Item(['key' => $this->key, 'type' => null, 'enabled' => true, 'depth' => 0, 'values' => $this->values], $this->subfields)->get($name) : null;
    }

    public function __get(string $name): mixed
    {
        return $this->get($name);
    }

    public function __isset(string $name): bool
    {
        return isset($this->subfields[$name]);
    }

    /**
     * The stored item values, as saved in the field.
     *
     * @return array<string, mixed>
     */
    public function stored(): array
    {
        return $this->values;
    }

    /**
     * The values the file's details are read from: the page's own, with a library file's row under them.
     *
     * @return array<string, mixed>
     */
    protected function details(): array
    {
        return $this->library === [] ? $this->values : LibraryFallback::under($this->values, $this->library);
    }

    public function __toString(): string
    {
        return $this->url();
    }
}
