<?php

declare(strict_types=1);

namespace LynxCms\Media\Console;

use Illuminate\Console\Command;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Actions\BackfillMedia;
use LynxCms\Media\Library\LibraryThumbs;
use Override;

/**
 * Adds the library's rows for files stored before it existed (media.backfill), then queues the
 * library screen's thumbnails for every image (LibraryThumbs).
 *
 * @internal
 */
final class BackfillMediaCommand extends Command
{
    #[Override]
    protected $signature = 'lynx:media:backfill {--dry-run : Count without writing}';

    #[Override]
    protected $description = 'Add files pages already hold to the media library';

    public function handle(): int
    {
        $result = Value::map(lynx()->run(BackfillMedia::class, dryRun: (bool) $this->option('dry-run'))->value);
        $rows = Value::int($result['rows'] ?? 0);
        $pages = Value::int($result['pages'] ?? 0);

        $this->components->info(($this->option('dry-run') ? 'Would add' : 'Added')." {$rows} file(s) to the media library from {$pages} page(s).");

        if (! $this->option('dry-run')) {
            $thumbs = app(LibraryThumbs::class)->queueAll();
            $this->components->info("Queued {$thumbs} thumbnail(s) for the library screen.");
        }

        return self::SUCCESS;
    }
}
