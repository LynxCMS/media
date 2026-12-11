<?php

declare(strict_types=1);

namespace LynxCms\Media\Actions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Actions\Action;
use LynxCms\Core\Actions\Runner\ActionContext;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Library\MediaAccess;
use LynxCms\Media\MediaPaths;
use LynxCms\Media\MediaTables;

/**
 * Deletes a file from the media library, with its row, texts, usages and image sizes (ADR-0163).
 * A file pages use is refused without confirm_used, and always when one of those pages is
 * outside what the user may view. The files go once the action commits.
 *
 * @api
 */
final class DeleteMedia extends Action
{
    public function __construct(private readonly MediaAccess $access, private readonly MediaPaths $paths) {}

    public static function name(): string
    {
        return 'media.delete';
    }

    public static function description(): string
    {
        return 'Delete a file from the media library. A file pages use is refused with the list of those pages; ask your user, then send confirm_used: true to delete it from them too.';
    }

    public static function permission(): string
    {
        return 'media.delete';
    }

    public static function destructive(): bool
    {
        return true;
    }

    public static function rules(): array
    {
        return ['id' => ['required', 'integer'], 'confirm_used' => ['sometimes', 'boolean']];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The library file\'s id.')->required(),
            'confirm_used' => $schema->boolean()->description('True once your user confirmed deleting a file pages use. Those pages lose the file.'),
        ];
    }

    /**
     * @return array{deleted: string, pages: list<int>}
     */
    public function handle(Input $input, ActionContext $context): array
    {
        $row = DB::table(MediaTables::MEDIA)->where('id', Value::int($input->get('id')))->first();

        if ($row === null || ! $this->access->canSee($context->actor, $row)) {
            throw ValidationException::withMessages(['id' => Value::string(__('lynx-media::validation.library.file'))]);
        }

        $pages = $this->usedOn(Value::int($row->id), $context, (bool) $input->get('confirm_used', false));
        $path = Value::string($row->path);
        // A library video's captions files go with it (ADR-0167); their rows go by cascade.
        $captions = Value::strings(DB::table(MediaTables::TEXTS)->where('media_id', $row->id)->whereNotNull('captions')->pluck('captions')->all());
        DB::table(MediaTables::MEDIA)->where('id', $row->id)->delete();

        if (! $context->dryRun) {
            $disk = $this->paths->disk(false);
            DB::afterCommit(fn () => $disk->delete([$this->paths->path($path), ...$this->paths->variations($disk, $path), ...array_map($this->paths->path(...), $captions)]));
        }

        $context->changes->deleted('media', $path, "Delete {$path} from the media library", ['pages' => $pages]);

        return ['deleted' => $path, 'pages' => $pages];
    }

    /**
     * The pages (drafts as their page) that use the file, once deleting it there is allowed.
     *
     * @return list<int>
     */
    private function usedOn(int $id, ActionContext $context, bool $isConfirmed): array
    {
        $pageIds = Value::ints(DB::table(MediaTables::USAGES)->where('media_id', $id)->distinct()->pluck('page_id')->all());

        if ($pageIds === []) {
            return [];
        }

        if (count($this->access->viewablePages($context->actor, $pageIds)) < count($pageIds)) {
            throw ValidationException::withMessages(['id' => Value::string(__('lynx-media::validation.library.used_hidden'))]);
        }

        $owners = array_values(array_unique($this->access->owners($pageIds)));

        if (! $isConfirmed) {
            $paths = array_map(fn (int $page): string => lynx()->pages->get($page)?->url() ?? "#{$page}", $owners);
            throw ValidationException::withMessages(['confirm_used' => Value::string(__('lynx-media::validation.library.used', ['pages' => implode(', ', $paths)]))]);
        }

        return $owners;
    }
}
