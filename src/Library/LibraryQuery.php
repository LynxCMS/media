<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use LynxCms\Contracts\Actions\Actor;
use LynxCms\Core\Permissions\Authorizer;
use LynxCms\Core\Support\Tables;
use LynxCms\Media\MediaTables;

/**
 * The library screen's files (ADR-0161, ADR-0163), newest first: the files of a folder, or with a
 * search those of every folder whose name, tags, alt text or description holds the words. A user
 * sees library files with media.view and a page's files when they may view that page.
 *
 * @internal
 */
final readonly class LibraryQuery
{
    /** MIME prefixes of the screen's types besides documents. */
    private const array MIME_PREFIXES = ['images' => 'image/', 'video' => 'video/', 'audio' => 'audio/'];

    public function __construct(private Authorizer $authorizer) {}

    public function query(Actor $actor, LibraryFilter $filter): Builder
    {
        $query = DB::table(MediaTables::MEDIA)->orderByDesc('created_at')->orderByDesc('id');
        $this->visibleTo($query, $actor);
        $search = trim($filter->search);

        if ($search === '') {
            $query->where('folder_id', $filter->folder);
        } else {
            $this->search($query, $search);
        }

        $this->type($query, $filter->type);

        if ($filter->isUnused) {
            $query->whereNotExists(fn (Builder $usages) => $usages->selectRaw('1')->from(MediaTables::USAGES)->whereColumn(MediaTables::USAGES.'.media_id', MediaTables::MEDIA.'.id'));
        }

        if ($filter->isMissingAlt) {
            app(MissingAltTexts::class)->apply($query);
        }

        if ($filter->extensions !== []) {
            // Stored names end with the extension in lower case (UploadReader).
            $query->where(function (Builder $names) use ($filter): void {
                foreach ($filter->extensions as $extension) {
                    $names->orWhere('path', 'like', '%.'.$extension);
                }
            });
        }

        return $query;
    }

    private function visibleTo(Builder $query, Actor $actor): void
    {
        $seesLibrary = $this->authorizer->allows($actor, 'media.view');
        $scope = $this->authorizer->scopeOf($actor, 'pages.view');

        // Every page's files: only library files can still be out of sight.
        if ($scope === null && $this->authorizer->allows($actor, 'pages.view')) {
            $query->when(! $seesLibrary, fn (Builder $pageFiles) => $pageFiles->whereNotNull('home_page_id'));

            return;
        }

        $query->where(function (Builder $visible) use ($seesLibrary, $scope): void {
            $visible->when($seesLibrary, fn (Builder $library) => $library->orWhereNull('home_page_id'));
            $visible->orWhereExists(function (Builder $pages) use ($scope): void {
                $pages->selectRaw('1')->from(Tables::PAGES)->whereColumn(Tables::PAGES.'.id', MediaTables::MEDIA.'.home_page_id');
                $scope?->apply($pages);
            });
        });
    }

    private function search(Builder $query, string $search): void
    {
        $like = '%'.$search.'%';
        $query->where(fn (Builder $any) => $any
            ->whereLike('name', $like)
            ->orWhereLike('tags', $like)
            ->orWhereExists(fn (Builder $texts) => $texts->selectRaw('1')->from(MediaTables::TEXTS)
                ->whereColumn(MediaTables::TEXTS.'.media_id', MediaTables::MEDIA.'.id')
                ->where(fn (Builder $text) => $text->whereLike('alt', $like)->orWhereLike('description', $like))));
    }

    private function type(Builder $query, string $type): void
    {
        if (isset(self::MIME_PREFIXES[$type])) {
            $query->whereLike('mime', self::MIME_PREFIXES[$type].'%');
        } elseif ($type === 'documents') {
            foreach (self::MIME_PREFIXES as $prefix) {
                $query->whereNotLike('mime', $prefix.'%');
            }
        }
    }
}
