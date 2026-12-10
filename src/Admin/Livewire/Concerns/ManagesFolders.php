<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin\Livewire\Concerns;

use Illuminate\Validation\ValidationException;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Actions\DeleteMediaFolder;
use LynxCms\Media\Actions\SaveMediaFolder;

/**
 * The library screen's folder form: add a folder inside the open one, or rename the open one, and
 * delete it when empty. Refusals show beside the name input.
 *
 * @internal
 */
trait ManagesFolders
{
    /** The name in the folder form. */
    public string $folderName = '';

    /** The form renames the open folder when true, else adds one inside it. */
    public bool $isRenaming = false;

    public bool $isFolderFormOpen = false;

    public function newFolder(): void
    {
        $this->resetErrorBag('folderName');
        $this->folderName = '';
        $this->isRenaming = false;
        $this->isFolderFormOpen = true;
    }

    public function editFolder(): void
    {
        $trail = $this->folder === null ? [] : $this->folders()->trail($this->folder);
        $this->resetErrorBag('folderName');
        $this->folderName = Value::string(end($trail)['name'] ?? '');
        $this->isRenaming = $this->folder !== null;
        $this->isFolderFormOpen = $this->folder !== null;
    }

    public function saveFolder(): void
    {
        $parent = $this->isRenaming ? $this->parentOf($this->folder) : $this->folder;
        $input = array_filter(['id' => $this->isRenaming ? $this->folder : null, 'name' => $this->folderName, 'parent' => $parent], fn (mixed $value): bool => $value !== null);

        try {
            $saved = Value::int(Value::map(lynx()->run(SaveMediaFolder::class, $input)->value)['id'] ?? 0);
        } catch (ValidationException $exception) {
            $this->addError('folderName', Value::string(collect($exception->errors())->flatten()->first()));

            return;
        }

        $this->notify(__($this->isRenaming ? 'lynx-media::admin.library.folder_renamed' : 'lynx-media::admin.library.folder_added', ['name' => trim($this->folderName)]));
        $this->isFolderFormOpen = false;

        if (! $this->isRenaming) {
            $this->openFolder($saved);
        }
    }

    public function deleteFolder(): void
    {
        if ($this->folder === null) {
            return;
        }

        $parent = $this->parentOf($this->folder);

        try {
            lynx()->run(DeleteMediaFolder::class, ['id' => $this->folder]);
        } catch (ValidationException $exception) {
            $this->notify(Value::string(collect($exception->errors())->flatten()->first()), 'error');

            return;
        }

        $this->notify(__('lynx-media::admin.library.folder_deleted'));
        $this->openFolder($parent);
    }

    private function parentOf(?int $folder): ?int
    {
        if ($folder === null) {
            return null;
        }

        $trail = $this->folders()->trail($folder);

        return count($trail) > 1 ? $trail[count($trail) - 2]['id'] : null;
    }
}
