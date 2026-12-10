<?php

declare(strict_types=1);

namespace LynxCms\Media\Actions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Actions\Action;
use LynxCms\Core\Actions\Runner\ActionContext;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Core\Fields\FieldAccess;
use LynxCms\Core\Fields\Items\ItemFieldType;
use LynxCms\Core\Models\Field;
use LynxCms\Core\Pages\Page;
use LynxCms\Core\Pages\Saving\LockedFields;
use LynxCms\Core\Support\Value;
use LynxCms\Core\Templates\TemplateField;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\Library\LibraryUpload;
use LynxCms\Media\MediaPaths;
use LynxCms\Media\Uploads\UploadReader;

/**
 * Stores a file for a page's media field and returns the entry to save in it (ADR-0046): from a
 * URL (public servers only, see RemoteFile) or base64, which is how the admin sends uploads.
 * Checks the field's extensions, size and dimensions, scales images down to the field's maximum,
 * and writes {root}/{page id}/{name}. The page's value does not change until pages.save adds the
 * entry; files never saved are removed by media.prune. Without a page, the file goes to the media
 * library (LibraryUpload, ADR-0161).
 *
 * @api
 */
final class StoreMedia extends Action
{
    /**
     * Random characters at the end of a stored name. A public field's files are on the web
     * server's disk, served without asking Lynx, so the name is what keeps an unpublished page's
     * files from being guessed: 16 of [a-z0-9] is about 82 bits.
     */
    public const int SUFFIX_LENGTH = 16;

    public function __construct(private readonly MediaPaths $paths, private readonly UploadReader $uploads, private readonly LibraryUpload $library) {}

    public static function name(): string
    {
        return 'media.store';
    }

    public static function description(): string
    {
        return 'Store an image or file for a page\'s media field, from a URL or base64, and get the entry to add to the field\'s value with pages.save. Without a page, store it in the media library.';
    }

    /** pages.edit on the page for a field's file, media.upload for a library file. */
    public static function permission(): string
    {
        return 'pages.edit|media.upload';
    }

    public static function rules(): array
    {
        return [
            'page' => ['sometimes', 'nullable'],
            'field' => ['required_with:page', 'nullable', 'string'],
            'folder' => ['sometimes', 'nullable', 'integer'],
            'url' => ['sometimes', 'nullable', 'url'],
            'base64' => ['sometimes', 'nullable', 'string'],
            'filename' => ['sometimes', 'nullable', 'string', 'max:200'],
            'language' => ['sometimes', 'nullable', 'string', 'max:32'],
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->string()->description('Id, default-language path or name of the page. Leave it out to store the file in the media library.'),
            'field' => $schema->string()->description('Name of an images or files field of the page\'s template. Required with page.'),
            'folder' => $schema->integer()->description('For a library file: the id of the library folder to put it in. Leave it out for the Main library, the top level.'),
            'url' => $schema->string()->description('Download the file from this URL, on a public web server (http or https).'),
            'base64' => $schema->string()->description('Or the file\'s content, base64 encoded.'),
            'filename' => $schema->string()->description('Name to store it under, e.g. "poster.jpg". Defaults to the URL\'s name.'),
            'language' => $schema->string()->description('For a field with a file per language: the language code the file is for. Leave it out for every language.'),
        ];
    }

    /**
     * @return array<string, mixed> the entry's values: file, bytes, mime (and width, height for
     *                              images); for a library file also its row's id
     */
    public function handle(Input $input, ActionContext $context): array
    {
        if (Value::string($input->get('page')) === '') {
            return $this->library->store($input, $context);
        }

        $page = lynx()->pages->get(Value::string($input->get('page'))) ?? throw ValidationException::withMessages(['page' => Value::string(__('lynx-media::validation.page'))]);
        $context->authorize('pages.edit', $page);
        [$field, $owner] = $this->mediaField($page, (string) $input->string('field'));
        $this->assertWritable($owner);
        $type = $field->fieldType();
        assert($type instanceof MediaFieldType);
        $settings = $field->config();
        $upload = $this->uploads->read($input, $type, $settings);
        $file = $page->id.'/'.Str::slug(pathinfo($upload->name, PATHINFO_FILENAME)).'-'.Str::lower(Str::random(self::SUFFIX_LENGTH)).'.'.$upload->extension;
        $values = ['file' => $file] + $upload->values + $this->language($input);

        if (! $context->dryRun) {
            $path = $this->paths->path($file);
            $disk = $this->paths->disk(MediaFieldType::isPrivate($settings));
            $disk->put($path, $upload->contents);
            DB::afterRollBack(fn () => $disk->delete($path));
        }

        $context->changes->created('file', $file, "Store {$file} for {$field->name} on page {$page->name()}", $values);

        return $values;
    }

    /**
     * The language the file is for (ADR-0150), when one is given.
     *
     * @return array{language?: string}
     */
    private function language(Input $input): array
    {
        $code = trim((string) $input->string('language'));

        if ($code === '') {
            return [];
        }

        return lynx()->languages->find($code) !== null ? ['language' => $code] : throw ValidationException::withMessages(['language' => Value::string(__('lynx-media::validation.language', ['language' => $code]))]);
    }

    /** A media field of the page's template, or a media subfield of one of its repeaters or matrices. */
    /** Refuses what pages.save would refuse for the field, before a file is written in its name. */
    private function assertWritable(TemplateField $owner): void
    {
        if ($owner->isLocked() && ! app(LockedFields::class)->mayWrite()) {
            throw ValidationException::withMessages(['field' => Value::string(__('lynx::validation.values.locked'))]);
        }

        if (! app(FieldAccess::class)->canEdit($owner->field)) {
            throw ValidationException::withMessages(['field' => Value::string(__('lynx::validation.values.no_access'))]);
        }
    }

    /**
     * The media field, and the template's field that holds it: itself, or the repeater or matrix
     * its items are in.
     *
     * @return array{0: Field, 1: TemplateField}
     */
    private function mediaField(Page $page, string $name): array
    {
        $templateField = $page->templateField($name);

        if ($templateField instanceof TemplateField && $templateField->field->fieldType() instanceof MediaFieldType) {
            return [$templateField->field, $templateField];
        }

        foreach (lynx()->templates->fields($page->template()->name) as $templateField) {
            $type = $templateField->field->fieldType();

            foreach ($type instanceof ItemFieldType ? $type->allSubfields($templateField->field->config()) : [] as $subfield) {
                if ($subfield->name() === $name && $subfield->type() instanceof MediaFieldType) {
                    return [$subfield->field, $templateField];
                }
            }
        }

        throw ValidationException::withMessages(['field' => Value::string(__('lynx-media::validation.field', ['template' => $page->template()->name, 'field' => $name]))]);
    }
}
