<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Core\Pages\Concerns\ResolvesPages;
use LynxCms\Core\Pages\Page;
use LynxCms\Core\Support\Tables;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaTables;

/**
 * When pages stopped using a file, for the Unused media insight (ADR-0163): a file that lost its
 * last usage is unused from then, and one a page uses again is not. The usage index notes both;
 * deleting pages notes it before their usages go with them.
 *
 * @internal
 */
final class UnusedSince
{
    use ResolvesPages;

    private const int CHUNK = 500;

    /**
     * Files no page uses, and no library video has as its poster (ADR-0167): a poster is used
     * wherever its video is.
     */
    public static function whereUnused(Builder $query): Builder
    {
        return $query->whereNotExists(fn (Builder $usages) => $usages->selectRaw('1')->from(MediaTables::USAGES)->whereColumn(MediaTables::USAGES.'.media_id', MediaTables::MEDIA.'.id'))
            ->whereNotExists(fn (Builder $videos) => $videos->selectRaw('1')->from(MediaTables::MEDIA.' as videos')->whereColumn('videos.poster_id', MediaTables::MEDIA.'.id'));
    }

    /**
     * @param  list<int>  $released  files that lost a usage
     * @param  list<int>  $used  files pages use now
     */
    public function note(array $released, array $used): void
    {
        foreach (array_chunk($used, self::CHUNK) as $chunk) {
            DB::table(MediaTables::MEDIA)->whereIn('id', $chunk)->whereNotNull('unused_since')->update(['unused_since' => null]);
        }

        foreach (array_chunk(array_values(array_diff($released, $used)), self::CHUNK) as $chunk) {
            DB::table(MediaTables::MEDIA)->whereIn('id', $chunk)->whereNull('unused_since')
                ->where(fn (Builder $unused): Builder => self::whereUnused($unused))
                ->update(['unused_since' => now()]);
        }
    }

    /**
     * Before DeletePage: the files only the deleted pages (the branch and its drafts) use become
     * unused now, as their usages go when the pages do. Inside the action's transaction, so a
     * refused deletion changes nothing.
     */
    public function beforeDelete(Input $input): Input
    {
        $reference = $input->get('page');
        $page = is_int($reference) || is_string($reference) ? rescue(fn (): Page => $this->resolvePageReference($reference), report: false) : null;

        if ($page === null || $page->id === null) {
            return $input;
        }

        $branch = Value::ints(DB::table(Tables::PAGE_CLOSURE)->where('ancestor_id', $page->id)->pluck('descendant_id')->all());
        $pages = [...$branch, ...Value::ints(DB::table(Tables::PAGES)->whereIn('draft_of', $branch)->pluck('id')->all())];
        $files = Value::ints(DB::table(MediaTables::USAGES)->whereIn('page_id', $pages)->distinct()->pluck('media_id')->all());

        foreach (array_chunk($files, self::CHUNK) as $chunk) {
            DB::table(MediaTables::MEDIA)->whereIn('id', $chunk)->whereNull('unused_since')
                ->whereNotExists(fn (Builder $usages) => $usages->selectRaw('1')->from(MediaTables::USAGES)
                    ->whereColumn(MediaTables::USAGES.'.media_id', MediaTables::MEDIA.'.id')->whereNotIn('page_id', $pages))
                ->update(['unused_since' => now()]);
        }

        return $input;
    }
}
