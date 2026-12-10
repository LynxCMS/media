<?php

declare(strict_types=1);

namespace LynxCms\Media;

use Illuminate\Support\Str;
use LynxCms\Core\Content\PageFiles;
use LynxCms\Media\Actions\StoreMedia;
use LynxCms\Media\Library\LibraryRows;

/**
 * Media files for content packages (ADR-0050): read from and written to the media disk, in the
 * page's folder. A file of the same name and contents is reused, so importing twice stores once.
 *
 * @internal
 */
final readonly class MediaPageFiles implements PageFiles
{
    public function __construct(private MediaPaths $paths) {}

    /** The file from whichever disk holds it: public fields' or private ones' (ADR-0077). */
    public function read(string $file): ?string
    {
        $path = $this->paths->path($file);

        foreach ($this->paths->disks() as $disk) {
            if ($disk->exists($path)) {
                return $disk->get($path);
            }
        }

        return null;
    }

    public function write(int $pageId, string $file, string $contents, bool $dryRun = false): string
    {
        // A library file is shared (ADR-0162): a copy of the page uses the same one, while it is stored.
        $row = app(LibraryRows::class)->findByPath($this->paths->diskName(false), $file);

        if ($row !== null && $row->home_page_id === null && $this->paths->disk(false)->exists($this->paths->path($file))) {
            return $file;
        }

        $name = basename($file);
        $target = "{$pageId}/{$name}";
        $existing = $this->read($target);

        if ($existing === $contents) {
            return $target;
        }

        if ($existing !== null) {
            $target = "{$pageId}/".pathinfo($name, PATHINFO_FILENAME).'-'.Str::lower(Str::random(StoreMedia::SUFFIX_LENGTH)).'.'.pathinfo($name, PATHINFO_EXTENSION);
        }

        if (! $dryRun) {
            $this->paths->disk()->put($this->paths->path($target), $contents);
        }

        return $target;
    }
}
