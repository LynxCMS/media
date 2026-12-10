<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use LynxCms\Contracts\Actions\Actor;
use LynxCms\Core\Permissions\Authorizer;
use LynxCms\Core\Support\Tables;
use LynxCms\Core\Support\Value;

/**
 * Who sees a file in the library (ADR-0163): a library file with media.view, a page file with
 * pages.view on its uploading page. A draft counts as its page.
 *
 * @internal
 */
final readonly class MediaAccess
{
    public function __construct(private Authorizer $authorizer) {}

    public function canSee(Actor $actor, object $row): bool
    {
        $home = $row->home_page_id ?? null;

        return $home === null
            ? $this->authorizer->allows($actor, 'media.view')
            : $this->viewablePages($actor, [Value::int($home)]) !== [];
    }

    /**
     * The given pages the actor may view; a draft is viewable when its page is.
     *
     * @param  list<int>  $pageIds
     * @return list<int>
     */
    public function viewablePages(Actor $actor, array $pageIds): array
    {
        if ($pageIds === [] || ! $this->authorizer->allows($actor, 'pages.view')) {
            return [];
        }

        $owners = $this->owners($pageIds);
        $scope = $this->authorizer->scopeOf($actor, 'pages.view');
        $covered = $scope?->covering(array_values(array_unique($owners))) ?? array_values($owners);

        return array_values(array_filter($pageIds, fn (int $id): bool => in_array($owners[$id] ?? $id, $covered, true)));
    }

    /**
     * Each page's own id, or for a draft its page's.
     *
     * @param  list<int>  $pageIds
     * @return array<int, int>
     */
    public function owners(array $pageIds): array
    {
        $owners = [];

        foreach (DB::table(Tables::PAGES)->whereIn('id', $pageIds)->get(['id', 'draft_of']) as $row) {
            $owners[Value::int($row->id)] = Value::int($row->draft_of ?? $row->id);
        }

        return $owners;
    }
}
