<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin;

use LynxCms\Admin\Editor\FieldAddress;
use LynxCms\Admin\Tree\DefaultPresenter;
use LynxCms\Contracts\Actions\Actor;
use LynxCms\Core\Fields\FieldRegistry;
use LynxCms\Media\Library\LibraryRows;
use LynxCms\Media\Library\MediaAccess;

/**
 * A file's Used in list (ADR-0163): the pages the user may view, each with a link to the field that
 * uses the file (a draft's use links to its page), and how many other pages use it, unnamed.
 *
 * @internal
 */
final readonly class UsedIn
{
    public function __construct(private MediaAccess $access, private LibraryRows $rows) {}

    /**
     * @return array{pages: list<array{id: int, title: string, url: string}>, hidden: int}
     */
    public function of(Actor $actor, int $mediaId): array
    {
        $usages = $this->rows->usages($mediaId);
        $owners = $this->access->owners(array_column($usages, 'page'));
        $visible = $this->access->viewablePages($actor, array_values(array_unique($owners)));
        $pages = [];

        foreach ($usages as $usage) {
            $owner = $owners[$usage['page']] ?? $usage['page'];
            $page = in_array($owner, $visible, true) && ! isset($pages[$owner]) ? lynx()->pages->get($owner) : null;

            if ($page !== null) {
                $field = app(FieldRegistry::class)->find($usage['field']);
                $pages[$owner] = ['id' => $owner, 'title' => (new DefaultPresenter)->title($page), 'url' => $field === null ? route('lynx.admin.pages.edit', $owner) : FieldAddress::url($owner, $field->name, $usage['item'])];
            }
        }

        return ['pages' => array_values($pages), 'hidden' => count(array_diff(array_unique(array_values($owners)), $visible))];
    }
}
