<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use LynxCms\Core\Actions\Fields\MakeFieldTranslatable;
use LynxCms\Core\Actions\Pages\DeletePage;
use LynxCms\Core\Actions\Pages\PurgeOrphanedValues;
use LynxCms\Core\Actions\Pages\SavePage;
use LynxCms\Core\Actions\Runner\HookRegistry;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Core\Pages\Page;

/**
 * Syncs the library's usages inside the actions that change media values (ADR-0165). pages.save
 * covers drafts, duplicates, translations, revision restores and imports, which save through it;
 * foreign keys take usages away with their page, field or language. The index is resolved when a
 * hook runs: it reads the request's field and language registries.
 *
 * @internal
 */
final readonly class LibraryHooks
{
    public function __construct(private HookRegistry $hooks) {}

    public function listen(): void
    {
        $this->hooks->after(SavePage::class, function (mixed $page): void {
            if ($page instanceof Page && $page->id !== null) {
                app(MediaUsageIndex::class)->sync([(int) $page->id]);
            }
        });

        // Deleted pages take their usages with them: note first which files that leaves unused.
        $this->hooks->before(DeletePage::class, fn (Input $input): Input => app(UnusedSince::class)->beforeDelete($input));

        // Both change which values pages hold without naming the pages up front: resync them all.
        foreach ([PurgeOrphanedValues::class, MakeFieldTranslatable::class] as $action) {
            $this->hooks->after($action, fn (): int => app(MediaUsageIndex::class)->syncAll());
        }
    }
}
