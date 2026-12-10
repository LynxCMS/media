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
 * Adds a folder to the media library, or renames and moves one (ADR-0161).
 *
 * @api
 */
final class SaveMediaFolder extends Action
{
    public function __construct(private readonly LibraryFolders $folders) {}

    public static function name(): string
    {
        return 'media.folders.save';
    }

    public static function description(): string
    {
        return 'Add a folder to the media library, or rename or move one.';
    }

    public static function permission(): string
    {
        return 'media.manage';
    }

    public static function rules(): array
    {
        return [
            'id' => ['sometimes', 'nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'parent' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The folder to rename or move. Leave it out to add a folder.'),
            'name' => $schema->string()->description('The folder\'s name, unique among the folders beside it.')->required(),
            'parent' => $schema->integer()->description('The folder to put it in. Leave it out for the Main library, the top level.'),
        ];
    }

    /**
     * @return array{id: int, name: string, parent: int|null}
     */
    public function handle(Input $input, ActionContext $context): array
    {
        $id = $input->get('id') === null ? null : Value::int($input->get('id'));
        $parent = $input->get('parent') === null ? null : Value::int($input->get('parent'));
        $name = trim(Value::string($input->get('name')));

        if ($id !== null && ! $this->folders->exists($id)) {
            throw ValidationException::withMessages(['id' => Value::string(__('lynx-media::validation.library.folder'))]);
        }

        $saved = $this->folders->save($id, $name, $parent);
        $values = ['id' => $saved, 'name' => $name, 'parent' => $parent];
        $id === null
            ? $context->changes->created('media_folder', (string) $saved, "Add media folder {$name}", $values)
            : $context->changes->updated('media_folder', (string) $saved, "Change media folder {$name}", $values);

        return $values;
    }
}
