<?php

declare(strict_types=1);

namespace LynxCms\Media;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Actions\Fields\UpdateField;
use LynxCms\Core\Actions\Runner\ActionContext;
use LynxCms\Core\Actions\Runner\HookRegistry;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Core\Fields\Items\ItemFieldType;
use LynxCms\Core\Models\Field;
use LynxCms\Core\Support\Tables;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\Library\LibraryFilesInField;
use LynxCms\Media\Library\MediaUsageIndex;

/**
 * Moves a media field's files to the other disk when its "private" setting changes (ADR-0077):
 * every file its values name, in the field itself, inside repeater and matrix items, and in
 * revisions. Files are copied within fields.update, so a rollback leaves the old disk as it was,
 * and the originals and their image sizes are deleted only once the change commits. Sizes are
 * made again on the new disk when next asked for. The library's rows follow (ADR-0165). A field
 * holding library files, which are shared, stays public until they are removed.
 *
 * @internal
 */
final class MovePrivateMedia
{
    /** @var array<string, bool> field name => private before the update */
    private array $wasPrivate = [];

    public function __construct(private readonly MediaPaths $paths, private readonly HookRegistry $hooks) {}

    public function listen(): void
    {
        $this->hooks->before(UpdateField::class, function (Input $input, ActionContext $context): void {
            $field = lynx()->fields->find((string) $input->string('field'));

            if ($field?->fieldType() instanceof MediaFieldType) {
                $this->wasPrivate[$field->name] = MediaFieldType::isPrivate($field->config());
                $this->refuseLibraryFiles($field, $input, $context);
            }
        });

        $this->hooks->after(UpdateField::class, function (mixed $field, Input $input, ActionContext $context): void {
            if ($field instanceof Field && array_key_exists($field->name, $this->wasPrivate)) {
                $wasPrivate = $this->wasPrivate[$field->name];
                unset($this->wasPrivate[$field->name]);

                if ($wasPrivate !== MediaFieldType::isPrivate($field->config())) {
                    $this->move($field, $wasPrivate, $context);
                    // Private files leave the library; files made public join it (ADR-0165).
                    app(MediaUsageIndex::class)->syncAll();
                }
            }
        });
    }

    /**
     * Library files are shared and stay on the public disk (ADR-0162): a field holding one can't
     * become private, or its pages would name files missing from the private disk, and the
     * library, which skips private fields, would count them as unused.
     */
    private function refuseLibraryFiles(Field $field, Input $input, ActionContext $context): void
    {
        $settings = Value::map($input->all()['settings'] ?? []);

        if (MediaFieldType::isPrivate($field->config()) || ! MediaFieldType::isPrivate($settings)) {
            return;
        }

        $library = app(LibraryFilesInField::class);
        $count = $library->count($field->id);

        if ($count > 0) {
            throw ValidationException::withMessages(['settings.private' => trans_choice('lynx-media::validation.private_library', $count, ['files' => $library->describe($field->id, $context->actor)])]);
        }
    }

    private function move(Field $field, bool $wasPrivate, ActionContext $context): void
    {
        $files = $this->files($field);
        $to = $wasPrivate ? 'the public disk' : 'the private disk';
        $context->changes->schema('field', "Move the {$this->count($files)} of field {$field->name} to {$to}", ['field' => $field->name, 'files' => $files]);

        if ($context->dryRun) {
            return;
        }

        $source = $this->paths->disk($wasPrivate);
        $target = $this->paths->disk(! $wasPrivate);

        foreach ($files as $file) {
            $path = $this->paths->path($file);

            if ($source->exists($path)) {
                $target->put($path, (string) $source->get($path));
                DB::afterRollBack(fn () => $target->delete($path));
                DB::afterCommit(fn () => $source->delete([$path, ...$this->paths->variations($source, $file)]));
            }
        }
    }

    /**
     * Every stored file the field's values name, wherever they are kept, and only in the folder of
     * the page holding the value (or of the page a draft belongs to): a value naming another
     * page's file never makes that file change disks.
     *
     * @return list<string>
     */
    private function files(Field $field): array
    {
        $files = [];
        $originals = array_map(Value::int(...), DB::table(Tables::PAGES)->whereNotNull('draft_of')->pluck('draft_of', 'id')->all());
        $sources = [DB::table($field->table())->where('language_id', 0)->get(['page_id', 'data'])->map(fn (object $row): array => [$row->page_id, [$field->name => json_decode(Value::string($row->data), true)]])->all()];

        foreach (lynx()->fields->all() as $other) {
            if ($other->fieldType() instanceof ItemFieldType && $other->name !== $field->name) {
                $sources[] = DB::table($other->table())->get(['page_id', 'data'])->map(fn (object $row): array => [$row->page_id, json_decode(Value::string($row->data), true)])->all();
            }
        }

        $sources[] = DB::table(Tables::REVISIONS)->get(['page_id', 'values'])->map(fn (object $row): array => [$row->page_id, json_decode(Value::string($row->values), true)])->all();

        foreach (array_merge(...$sources) as [$pageId, $data]) {
            $pageId = Value::int($pageId);
            $this->collect($data, $field->name, [(string) $pageId, (string) ($originals[$pageId] ?? $pageId)], $files);
        }

        return array_values(array_unique($files));
    }

    /**
     * Files of the media items under the key $name, anywhere in $data, that sit in one of $folders.
     *
     * @param  list<string>  $folders
     * @param  list<string>  $files
     */
    private function collect(mixed $data, string $name, array $folders, array &$files): void
    {
        if (! is_array($data)) {
            return;
        }

        foreach ($data as $key => $value) {
            if ($key === $name && is_array($value)) {
                foreach ($value as $item) {
                    $file = is_array($item) ? Value::string(Value::map($item['values'] ?? [])['file'] ?? '') : '';

                    if ($file !== '' && in_array(strstr($file, '/', true), $folders, true)) {
                        $files[] = $file;
                    }
                }
            } else {
                $this->collect($value, $name, $folders, $files);
            }
        }
    }

    /** @param  list<string>  $files */
    private function count(array $files): string
    {
        return count($files) === 1 ? '1 file' : count($files).' files';
    }
}
