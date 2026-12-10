<?php

declare(strict_types=1);

namespace LynxCms\Media\Actions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use LynxCms\Core\Actions\Action;
use LynxCms\Core\Actions\Runner\ActionContext;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Media\Library\MediaUsageIndex;
use LynxCms\Media\MediaTables;

/**
 * Adds the library's rows and usages for files pages hold (ADR-0161, ADR-0165): what a site
 * stored before the library existed, or anything the index missed. Syncs every page in chunks;
 * running it again changes nothing. No file moves and no value changes.
 *
 * @api
 */
final class BackfillMedia extends Action
{
    public function __construct(private readonly MediaUsageIndex $index) {}

    public static function name(): string
    {
        return 'media.backfill';
    }

    public static function description(): string
    {
        return 'Add the media library\'s rows and usages for files pages already hold.';
    }

    public static function permission(): string
    {
        return 'media.manage';
    }

    public static function exposedAsTool(): bool
    {
        return false;
    }

    public static function rules(): array
    {
        return [];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [];
    }

    /**
     * @return array{pages: int, rows: int}
     */
    public function handle(Input $input, ActionContext $context): array
    {
        $before = DB::table(MediaTables::MEDIA)->count();
        $pages = $this->index->syncAll();
        $rows = DB::table(MediaTables::MEDIA)->count() - $before;

        if ($rows > 0) {
            $context->changes->created('media', 'library', "Add {$rows} file(s) to the media library from {$pages} page(s)", ['rows' => $rows, 'pages' => $pages]);
        }

        return ['pages' => $pages, 'rows' => $rows];
    }
}
