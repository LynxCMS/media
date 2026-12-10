<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use LynxCms\Contracts\Actions\Actor;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaTables;

/**
 * The library files a field holds, named for a refusal: the first few files, each with the
 * titles of the pages holding it that the actor may view, and counts of the rest. A draft counts
 * as the page it belongs to.
 *
 * @internal
 */
final readonly class LibraryFilesInField
{
    /** Files named in the message; the others are counted. */
    private const int NAMED_FILES = 3;

    /** Pages named for each file; the others, and pages the actor can't view, are counted. */
    private const int NAMED_PAGES = 3;

    public function __construct(private MediaAccess $access) {}

    /** How many library files the field holds, on any page. */
    public function count(int $fieldId): int
    {
        return $this->usages($fieldId)->distinct()->count(MediaTables::USAGES.'.media_id');
    }

    /** The files and their pages, as "harbor.jpg (Alpha, Beta); logo.png (Home); 2 more files". */
    public function describe(int $fieldId, Actor $actor): string
    {
        $pagesByFile = [];

        foreach ($this->usages($fieldId)->orderBy(MediaTables::MEDIA.'.name')->get([MediaTables::MEDIA.'.name', MediaTables::USAGES.'.media_id', MediaTables::USAGES.'.page_id']) as $row) {
            $pagesByFile[Value::int($row->media_id)]['name'] = Value::string($row->name);
            $pagesByFile[Value::int($row->media_id)]['pages'][] = Value::int($row->page_id);
        }

        $parts = [];

        foreach (array_slice($pagesByFile, 0, self::NAMED_FILES) as $file) {
            $parts[] = Value::string($file['name']).' ('.$this->pages(Value::ints($file['pages']), $actor).')';
        }

        if (count($pagesByFile) > self::NAMED_FILES) {
            $parts[] = trans_choice('lynx-media::validation.private_library_more_files', count($pagesByFile) - self::NAMED_FILES);
        }

        return implode('; ', $parts);
    }

    /** @param  list<int>  $pageIds */
    private function pages(array $pageIds, Actor $actor): string
    {
        $owners = array_values(array_unique($this->access->owners($pageIds)));
        $visible = $this->access->viewablePages($actor, $owners);
        $titles = [];

        foreach (array_slice($visible, 0, self::NAMED_PAGES) as $pageId) {
            $page = lynx()->pages->get($pageId);

            if ($page !== null) {
                $titles[] = Value::string($page->title ?? '') ?: $page->name;
            }
        }

        $others = count($owners) - count($titles);

        if ($others > 0) {
            $titles[] = trans_choice('lynx-media::validation.private_library_more_pages', $others);
        }

        return implode(', ', $titles);
    }

    private function usages(int $fieldId): Builder
    {
        return DB::table(MediaTables::USAGES)
            ->join(MediaTables::MEDIA, MediaTables::MEDIA.'.id', '=', MediaTables::USAGES.'.media_id')
            ->where(MediaTables::USAGES.'.field_id', $fieldId)
            ->whereNull(MediaTables::MEDIA.'.home_page_id');
    }
}
