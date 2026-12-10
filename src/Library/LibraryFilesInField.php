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

    /**
     * The first $files files by name, each with the first $pages pages holding it that the actor
     * may view, and how many other pages hold it (including those the actor can't view).
     *
     * @return list<array{id: int, name: string, pages: list<array{id: int, title: string, item: string}>, others: int}>
     */
    public function list(int $fieldId, Actor $actor, int $files, int $pages): array
    {
        $usagesByFile = [];

        foreach ($this->usages($fieldId)->orderBy(MediaTables::MEDIA.'.name')->orderBy(MediaTables::USAGES.'.id')->get([MediaTables::MEDIA.'.name', MediaTables::USAGES.'.media_id', MediaTables::USAGES.'.page_id', MediaTables::USAGES.'.item_key']) as $row) {
            $usagesByFile[Value::int($row->media_id)]['name'] = Value::string($row->name);
            $usagesByFile[Value::int($row->media_id)]['usages'][Value::int($row->page_id)] = Value::string($row->item_key);
        }

        $list = [];

        foreach (array_slice($usagesByFile, 0, $files, preserve_keys: true) as $id => $file) {
            $list[] = ['id' => $id, 'name' => Value::string($file['name'])] + $this->pages(Value::map($file['usages']), $actor, $pages);
        }

        return $list;
    }

    /** The files and their pages, as "harbor.jpg (Alpha, Beta); logo.png (Home); 2 more files". */
    public function describe(int $fieldId, Actor $actor): string
    {
        $parts = [];

        foreach ($this->list($fieldId, $actor, self::NAMED_FILES, self::NAMED_PAGES) as $file) {
            $titles = array_column($file['pages'], 'title');

            if ($file['others'] > 0) {
                $titles[] = trans_choice('lynx-media::validation.private_library_more_pages', $file['others']);
            }

            $parts[] = $file['name'].' ('.implode(', ', $titles).')';
        }

        $more = $this->count($fieldId) - count($parts);

        if ($more > 0) {
            $parts[] = trans_choice('lynx-media::validation.private_library_more_files', $more);
        }

        return implode('; ', $parts);
    }

    /**
     * @param  array<int|string, mixed>  $usages  page id => item key
     * @return array{pages: list<array{id: int, title: string, item: string}>, others: int}
     */
    private function pages(array $usages, Actor $actor, int $limit): array
    {
        $owners = $this->access->owners(array_map(intval(...), array_keys($usages)));
        $visible = $this->access->viewablePages($actor, array_values(array_unique($owners)));
        $pages = [];

        foreach ($usages as $pageId => $item) {
            $owner = $owners[(int) $pageId] ?? (int) $pageId;
            $page = count($pages) < $limit && in_array($owner, $visible, true) && ! isset($pages[$owner]) ? lynx()->pages->get($owner) : null;

            if ($page !== null) {
                $pages[$owner] = ['id' => $owner, 'title' => Value::string($page->title ?? '') ?: $page->name, 'item' => Value::string($item)];
            }
        }

        return ['pages' => array_values($pages), 'others' => count(array_unique(array_values($owners))) - count($pages)];
    }

    private function usages(int $fieldId): Builder
    {
        return DB::table(MediaTables::USAGES)
            ->join(MediaTables::MEDIA, MediaTables::MEDIA.'.id', '=', MediaTables::USAGES.'.media_id')
            ->where(MediaTables::USAGES.'.field_id', $fieldId)
            ->whereNull(MediaTables::MEDIA.'.home_page_id');
    }
}
