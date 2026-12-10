<?php

declare(strict_types=1);

namespace LynxCms\Media;

use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use LynxCms\Core\Support\Value;

/**
 * Where media files live (ADR-0046): {root}/{owner page id}/{file} on the configured disk, or on
 * the private disk for private fields (ADR-0077). Stored values hold "{owner page id}/{file}", so a
 * draft's copy of a value points at the same file, or a library file's "library/{row id}/{file}"
 * (ADR-0161).
 *
 * @internal
 */
final class MediaPaths
{
    /** A stored file's name: a page's folder or a library file's ("library/7"), then a plain name that doesn't start with a dot. */
    public const string STORED_NAME = '/^(?:\d+|library\/\d+)\/(?!\.)[A-Za-z0-9._-]+$/D';

    /** Set while a private field's files are written by code that names no field (content packages). */
    private bool $isWritingPrivate = false;

    /** The public disk, or the private one (ADR-0077). Null means the field being written now. */
    public function disk(?bool $private = null): Filesystem
    {
        return Storage::disk($this->diskName($private));
    }

    public function diskName(?bool $private = null): string
    {
        return ($private ?? $this->isWritingPrivate)
            ? Value::string(config('lynx-media.private_disk'), 'local')
            : Value::string(config('lynx-media.disk'), 'public');
    }

    /**
     * Both disks, once each: what pruning and deleting a page's folder go through.
     *
     * @return list<Filesystem>
     */
    public function disks(): array
    {
        $names = array_unique([$this->diskName(false), $this->diskName(true)]);

        return array_values(array_map(fn (string $name): Filesystem => Storage::disk($name), $names));
    }

    /**
     * Runs $callback with writes going to the private disk or not, for code that stores a field's
     * files without naming the field (content packages through PageFiles).
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function writing(bool $private, Closure $callback): mixed
    {
        $previous = $this->isWritingPrivate;
        $this->isWritingPrivate = $private;

        try {
            return $callback();
        } finally {
            $this->isWritingPrivate = $previous;
        }
    }

    /** The disk path of a stored value such as "42/photo.jpg". */
    public function path(string $file): string
    {
        return $this->root().'/'.ltrim($file, '/');
    }

    public function folder(int $owner): string
    {
        return $this->root().'/'.$owner;
    }

    /** A public file's address on the disk, or a private one's Lynx route. */
    public function url(string $file, bool $private = false): string
    {
        if (! $private) {
            return $this->disk(false)->url($this->path($file));
        }

        [$page, $name] = array_pad(explode('/', ltrim($file, '/'), 2), 2, '');

        return route('lynx.media', ['page' => $page, 'file' => $name]);
    }

    /** A signed link to a stored file, public or private, that works until $expires (Pagefile::temporaryUrl()). */
    public function temporaryUrl(string $file, bool $private, DateTimeInterface $expires): string
    {
        [$page, $name] = array_pad(explode('/', ltrim($file, '/'), 2), 2, '');

        return URL::temporarySignedRoute('lynx.media.signed', $expires, array_filter(['page' => $page, 'file' => $name, 'private' => $private ? 1 : null]));
    }

    /**
     * The image sizes made from a file ("42/photo.800x600.jpg" for "42/photo.jpg"), as disk paths.
     *
     * @return list<string>
     */
    public function variations(Filesystem $disk, string $file): array
    {
        $stem = pathinfo($file, PATHINFO_FILENAME).'.';
        $original = basename($file);

        return array_values(array_filter(
            $disk->files($this->path(dirname($file))),
            fn (string $path): bool => str_starts_with(basename($path), $stem) && basename($path) !== $original,
        ));
    }

    public function root(): string
    {
        return trim(Value::string(config('lynx-media.root'), 'lynx'), '/');
    }
}
