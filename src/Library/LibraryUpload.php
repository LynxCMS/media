<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Actions\Runner\ActionContext;
use LynxCms\Core\Actions\Runner\Input;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\FilesType;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\MediaPaths;
use LynxCms\Media\MediaTables;
use LynxCms\Media\Uploads\UploadReader;

/**
 * media.store without a page (ADR-0161): a file for the media library, stored at
 * {root}/library/{row id}/{name} on the public disk, with its row. An image follows an images
 * field's defaults, anything else a files field's; lynx-media.library.max_kb caps both. An
 * image's thumbnail is made once the row is saved (LibraryThumbs).
 *
 * @internal
 */
final readonly class LibraryUpload
{
    public function __construct(private UploadReader $uploads, private MediaPaths $paths) {}

    /**
     * @return array<string, mixed> the stored file's values, with its row's id
     */
    public function store(Input $input, ActionContext $context): array
    {
        $context->authorize('media.upload');
        $folderId = $this->folder($input);
        $type = $this->type($this->name($input));
        $settings = ['max_kb' => Value::int(config('lynx-media.library.max_kb'), UploadReader::DEFAULT_MAX_KB)];
        $upload = $this->uploads->read($input, $type, $settings);
        $now = now();
        $disk = $this->paths->diskName(false);
        $id = (int) DB::table(MediaTables::MEDIA)->insertGetId([
            'disk' => $disk,
            'path' => 'library/pending-'.Str::uuid(),
            'name' => basename($upload->name),
            'mime' => mb_substr(Value::string($upload->values['mime'] ?? ''), 0, 128),
            'bytes' => Value::int($upload->values['bytes'] ?? 0),
            'width' => isset($upload->values['width']) ? Value::int($upload->values['width']) : null,
            'height' => isset($upload->values['height']) ? Value::int($upload->values['height']) : null,
            'focus' => isset($upload->values['focus']) ? json_encode($upload->values['focus']) : null,
            'folder_id' => $folderId,
            'uploaded_by' => $context->actor->kind.($context->actor->id !== null ? ':'.$context->actor->id : ''),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $file = "library/{$id}/".(Str::slug(pathinfo($upload->name, PATHINFO_FILENAME)) ?: 'file').'.'.$upload->extension;
        DB::table(MediaTables::MEDIA)->where('id', $id)->update(['path' => $file]);

        if (! $context->dryRun) {
            $path = $this->paths->path($file);
            $this->paths->disk(false)->put($path, $upload->contents);
            DB::afterRollBack(fn () => $this->paths->disk(false)->delete($path));
            // Made once the row is saved, so the library screen has it at hand.
            DB::afterCommit(fn () => app(LibraryThumbs::class)->make($id));
        }

        // The focus point is the row's (media.update); a value that uses the file sets its own.
        $values = ['id' => $id, 'file' => $file] + array_diff_key($upload->values, ['focus' => true]);
        $context->changes->created('media', $file, "Store {$file} in the media library", $values);

        return $values;
    }

    /** The folder to put the file in, or null for the top folder. */
    private function folder(Input $input): ?int
    {
        $folder = $input->get('folder');

        if ($folder === null || $folder === '') {
            return null;
        }

        return DB::table(MediaTables::FOLDERS)->where('id', Value::int($folder))->exists()
            ? Value::int($folder)
            : throw ValidationException::withMessages(['folder' => Value::string(__('lynx-media::validation.library.folder'))]);
    }

    /** The name the file comes with: the given one, or the URL's. */
    private function name(Input $input): string
    {
        $name = Value::string($input->get('filename'));

        return $name !== '' ? $name : basename(Value::string(parse_url(Value::string($input->get('url')), PHP_URL_PATH)));
    }

    /** An images field's rules for an image's extension, a files field's for the rest. */
    private function type(string $name): MediaFieldType
    {
        $images = app(ImagesType::class);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return in_array($extension, $images->extensions([]), true) ? $images : app(FilesType::class);
    }
}
