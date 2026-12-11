<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LynxCms\Admin\AdminAccess;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Admin\LibraryFile;
use LynxCms\Media\Fields\AudioType;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\Fields\VideosType;
use LynxCms\Media\Library\LibraryFilter;
use LynxCms\Media\Library\LibraryFolders;
use LynxCms\Media\Library\LibraryPages;
use LynxCms\Media\Library\LibraryQuery;
use stdClass;

/**
 * Choose from library (ADR-0162, ADR-0163): the files the editor may see that a media field takes,
 * by folder or by search, to select and hand to the field. The field (MediaField, $owner) adds them
 * from their rows; pages.save checks them again.
 *
 * @internal
 */
final class LibraryPicker extends Component
{
    public const int PAGE_SIZE = 30;

    #[Locked]
    public string $field = '';

    /** The Livewire id of the media field the chosen files go to. */
    #[Locked]
    public string $owner = '';

    /** "poster" for a video's poster (ADR-0167): library images only, one of them. */
    #[Locked]
    public string $kind = '';

    /** How many more files the field takes; 0 for any number. */
    #[Locked]
    public int $remaining = 0;

    public ?int $folder = null;

    public string $search = '';

    public int $page = 1;

    /** @var list<int> */
    public array $selected = [];

    public function boot(AdminAccess $access): void
    {
        $access->authorizeScreen();
    }

    public function mount(): void
    {
        // A library video's poster (MediaDetails) is chosen for no field.
        if ($this->kind === 'poster' && $this->field === '') {
            return;
        }

        $definition = lynx()->fields->get($this->field);
        abort_unless($definition->fieldType() instanceof MediaFieldType && ! MediaFieldType::isPrivate($definition->config()), 404);
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function openFolder(?int $folder): void
    {
        $this->folder = $folder !== null && $this->folders()->exists($folder) ? $folder : null;
        $this->search = '';
        $this->page = 1;
    }

    public function goToPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    /** Selects a file, or deselects it; never more than the field still takes. */
    public function toggle(int $id): void
    {
        if (in_array($id, $this->selected, true)) {
            $this->selected = array_values(array_diff($this->selected, [$id]));
        } elseif ($this->remaining === 0 || count($this->selected) < $this->remaining) {
            $this->selected[] = $id;
        }
    }

    /** Hands the selected files to the field. */
    public function choose(): void
    {
        $this->dispatch('library-chosen-'.$this->owner, ids: $this->selected);
        $this->selected = [];
    }

    public function render(): View
    {
        $query = app(LibraryQuery::class)->query(app(AdminAccess::class)->actor(), $this->filter());
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $this->page = min($this->page, $lastPage);
        $rows = array_values(array_filter($query->forPage($this->page, self::PAGE_SIZE)->get()->all(), fn (mixed $row): bool => $row instanceof stdClass));

        return view('lynx-media::livewire.library-picker', [
            'files' => array_map(LibraryFile::fromRow(...), $rows),
            'folders' => trim($this->search) === '' ? $this->folders()->children($this->folder) : [],
            'trail' => $this->folder === null ? [] : $this->folders()->trail($this->folder),
            'total' => $total,
            'lastPage' => $lastPage,
            'pages' => LibraryPages::links($this->page, $lastPage),
        ]);
    }

    private function filter(): LibraryFilter
    {
        $isPoster = $this->kind === 'poster';
        $definition = $isPoster ? null : lynx()->fields->get($this->field);
        $type = $isPoster ? app(ImagesType::class) : $definition?->fieldType();
        $extensions = $type instanceof MediaFieldType ? $type->extensions($definition?->config() ?? []) : [];

        return new LibraryFilter($this->folder, $this->search, match (true) {
            $type instanceof ImagesType => 'images', $type instanceof VideosType => 'video', $type instanceof AudioType => 'audio', default => ''
        }, extensions: Value::strings($extensions));
    }

    private function folders(): LibraryFolders
    {
        return app(LibraryFolders::class);
    }
}
