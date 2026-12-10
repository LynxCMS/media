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
use LynxCms\Media\Library\LibraryDetails;
use LynxCms\Media\Library\LibraryFolders;
use LynxCms\Media\Library\MediaAccess;
use LynxCms\Media\MediaTables;

/**
 * Changes a library file's details (ADR-0162): alt text and description per language, tags, focus
 * point, decorative switch and folder. A file uploaded for a page can only change folder here: its
 * other details live on the page. Files the user cannot see are refused as missing.
 *
 * @api
 */
final class UpdateMedia extends Action
{
    public function __construct(private readonly LibraryDetails $details, private readonly LibraryFolders $folders, private readonly MediaAccess $access) {}

    public static function name(): string
    {
        return 'media.update';
    }

    public static function description(): string
    {
        return 'Change a media library file\'s alt text, description, tags, focus point, decorative switch or folder. Details left out keep their values. A file uploaded for a page can only change folder: edit its other details on the page.';
    }

    public static function permission(): string
    {
        return 'media.manage';
    }

    public static function rules(): array
    {
        return [
            'id' => ['required', 'integer'],
            'alt' => ['sometimes', 'array'],
            'alt.*' => ['nullable', 'string', 'max:1000'],
            'description' => ['sometimes', 'array'],
            'description.*' => ['nullable', 'string', 'max:1000'],
            'tags' => ['sometimes'],
            'focus' => ['sometimes', 'array'],
            'focus.x' => ['required_with:focus', 'numeric', 'between:0,100'],
            'focus.y' => ['required_with:focus', 'numeric', 'between:0,100'],
            'focus.zoom' => ['sometimes', 'numeric', 'between:0,100'],
            'decorative' => ['sometimes', 'boolean'],
            'folder' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The library file\'s id.')->required(),
            'alt' => $schema->object()->description('Alt text by language code, e.g. {"default": "A harbor at dawn"}. An empty text removes that language\'s.'),
            'description' => $schema->object()->description('Longer description by language code. An empty text removes that language\'s.'),
            'tags' => $schema->array()->items($schema->string())->description('Tags, replacing the current ones.'),
            'focus' => $schema->object()->description('Focus point in percent: {"x": 50, "y": 30, "zoom": 0}.'),
            'decorative' => $schema->boolean()->description('True when the image is only decoration: its alt text is then empty.'),
            'folder' => $schema->integer()->description('The folder to move it to; null for the Main library, the top level.'),
        ];
    }

    /**
     * @return array<string, mixed> the details changed
     */
    public function handle(Input $input, ActionContext $context): array
    {
        $id = Value::int($input->get('id'));
        $row = DB::table(MediaTables::MEDIA)->where('id', $id)->first(['id', 'path', 'home_page_id']);

        if ($row === null || ! $this->access->canSee($context->actor, $row)) {
            throw ValidationException::withMessages(['id' => Value::string(__('lynx-media::validation.library.file'))]);
        }

        $details = array_intersect_key($input->all(), array_flip(['alt', 'description', 'tags', 'focus', 'decorative', 'folder']));

        if ($row->home_page_id !== null && array_diff(array_keys($details), ['folder']) !== []) {
            throw ValidationException::withMessages(['id' => Value::string(__('lynx-media::validation.library.page_file'))]);
        }

        if (($details['folder'] ?? null) !== null && ! $this->folders->exists(Value::int($details['folder']))) {
            throw ValidationException::withMessages(['folder' => Value::string(__('lynx-media::validation.library.folder'))]);
        }

        $changed = $this->details->save($id, $details);
        $context->changes->updated('media', Value::string($row->path), 'Change the details of '.Value::string($row->path), $changed);

        return $changed;
    }
}
