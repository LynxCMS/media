<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Makes one library image's thumbnail (LibraryThumbs), queued by lynx:media:backfill. Unique per
 * file, and not retried: a thumbnail that can't be made is reported, and the screen shows the
 * original instead.
 *
 * @internal
 */
final class MakeLibraryThumb implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $mediaId) {}

    public function uniqueId(): string
    {
        return (string) $this->mediaId;
    }

    public function handle(LibraryThumbs $thumbs): void
    {
        $thumbs->make($this->mediaId);
    }
}
