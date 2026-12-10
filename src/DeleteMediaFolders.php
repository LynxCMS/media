<?php

declare(strict_types=1);

namespace LynxCms\Media;

use Illuminate\Support\Facades\DB;
use LynxCms\Core\Events\PageDeleted;
use LynxCms\Core\Support\Value;

/**
 * A page deleted for good takes its media folder with it (ADR-0046), except the files the library
 * has a row for, and their image sizes: they become library files (ADR-0161). Domain events come
 * after the transaction commits, so a rolled back delete keeps the files.
 *
 * @internal
 */
final readonly class DeleteMediaFolders
{
    public function __construct(private MediaPaths $paths) {}

    public function handle(PageDeleted $event): void
    {
        foreach ($event->pageIds as $pageId) {
            $kept = $this->libraryStems($pageId);

            foreach ($this->paths->disks() as $disk) {
                if ($kept === []) {
                    $disk->deleteDirectory($this->paths->folder($pageId));

                    continue;
                }

                $disk->delete(array_values(array_filter($disk->files($this->paths->folder($pageId)), fn (string $path): bool => ! isset($kept[$this->stem($path)]))));
            }
        }
    }

    /**
     * Names without extension of the folder's files the library keeps ("photo" for "photo.jpg",
     * which "photo.800x600.jpg" shares).
     *
     * @return array<string, true>
     */
    private function libraryStems(int $pageId): array
    {
        $stems = [];

        foreach (DB::table(MediaTables::MEDIA)->where('disk', $this->paths->diskName(false))->where('path', 'like', $pageId.'/%')->pluck('path') as $path) {
            $stems[$this->stem(Value::string($path))] = true;
        }

        return $stems;
    }

    private function stem(string $path): string
    {
        return explode('.', basename($path))[0];
    }
}
