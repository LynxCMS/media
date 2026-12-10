<?php

declare(strict_types=1);

namespace LynxCms\Media\Actions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Actions\Action;
use LynxCms\Core\Actions\Runner\ActionContext;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Library\LibraryFolders;

/**
 * Deletes an empty media library folder (ADR-0161). A folder with files or folders is refused.
 *
 * @api
 */
final class DeleteMediaFolder extends Action
{
    public function __construct(private readonly LibraryFolders $folders) {}

    public static function name(): string
    {
        return 'media.folders.delete';
    }

    public static function description(): string
    {
        return 'Delete an empty folder of the media library.';
    }

    public static function permission(): string
    {
        return 'media.manage';
    }

    public static function rules(): array
    {
        return ['id' => ['required', 'integer']];
    }

    public static function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->description('The folder to delete. It must hold no files or folders.')->required()];
    }

    /**
     * @return array{deleted: int}
     */
    public function handle(Input $input, ActionContext $context): array
    {
        $id = Value::int($input->get('id'));

        if (! $this->folders->exists($id)) {
            throw ValidationException::withMessages(['id' => Value::string(__('lynx-media::validation.library.folder'))]);
        }

        $this->folders->delete($id);
        $context->changes->deleted('media_folder', (string) $id, "Delete media folder {$id}");

        return ['deleted' => $id];
    }
}
