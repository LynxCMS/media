<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaTables;
use LynxCms\Media\Values\Pageimage;
use stdClass;
use Throwable;

/**
 * The library screen's thumbnails: the thumb preset of each image row. LibraryUpload makes one
 * when a file is uploaded, and lynx:media:backfill queues one per image stored before (as
 * MakeLibraryThumb jobs), so opening the library doesn't make 60 sizes at once. A thumbnail still
 * missing is made the first time the screen shows it.
 *
 * @internal
 */
final readonly class LibraryThumbs
{
    public const string PRESET = 'thumb';

    /** Rows read at a time when queueing every image. */
    private const int CHUNK = 500;

    /** The thumbnail of an image row; its file is made when its file() or url() is read. */
    public function image(stdClass $row): Pageimage
    {
        $original = new Pageimage('library', [
            'file' => Value::string($row->path ?? ''),
            'width' => Value::int($row->width ?? 0),
            'height' => Value::int($row->height ?? 0),
            'focus' => Value::map(json_decode(Value::string($row->focus ?? ''), true)),
        ]);

        return $original->preset(self::PRESET);
    }

    /** Makes the thumbnail of the image with this id, unless it exists; a failure is reported. */
    public function make(int $id): void
    {
        $row = app(LibraryRows::class)->find($id);

        if ($row === null || ! str_starts_with(Value::string($row->mime ?? ''), 'image/')) {
            return;
        }

        try {
            $this->image($row)->file();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Queues a MakeLibraryThumb job for every image in the library.
     *
     * @return int the jobs queued
     */
    public function queueAll(): int
    {
        $count = 0;

        foreach (DB::table(MediaTables::MEDIA)->whereLike('mime', 'image/%')->select('id')->lazyById(self::CHUNK) as $row) {
            MakeLibraryThumb::dispatch(Value::int($row->id));
            $count++;
        }

        return $count;
    }
}
