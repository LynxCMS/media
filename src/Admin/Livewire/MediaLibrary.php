<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use LynxCms\Admin\AdminAccess;
use LynxCms\Admin\Livewire\Concerns\Notifies;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Actions\StoreMedia;
use LynxCms\Media\Admin\LibraryFile;
use LynxCms\Media\Admin\Livewire\Concerns\ManagesFolders;
use LynxCms\Media\Fields\FilesType;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\Images\ImageLimits;
use LynxCms\Media\Library\AltTexts;
use LynxCms\Media\Library\LibraryFilter;
use LynxCms\Media\Library\LibraryFolders;
use LynxCms\Media\Library\LibraryQuery;
use stdClass;

/**
 * The media library screen (ADR-0161): the open folder's folders and files, a grid or a list,
 * newest first, PAGE_SIZE at a time; a search across every folder, a type filter, Unused and
 * Missing alt text;
 * uploads into the open folder through media.store, from the upload dialog; the list view's alt
 * text column (AltTexts); and the folder form (ManagesFolders).
 * A file's details open in MediaDetails.
 *
 * @internal
 */
final class MediaLibrary extends Component
{
    use ManagesFolders;
    use Notifies;
    use WithFileUploads;

    public const int PAGE_SIZE = 60;

    public const array VIEWS = ['grid', 'list'];

    /** Pages linked on either side of the current one. */
    private const int PAGE_WINDOW = 2;

    /** The open folder; null for the Main library. */
    #[Url]
    public ?int $folder = null;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $type = '';

    #[Url(as: 'unused')]
    public bool $isUnused = false;

    #[Url(as: 'no_alt')]
    public bool $isMissingAlt = false;

    #[Url]
    public string $view = 'grid';

    #[Url]
    public int $page = 1;

    /** @var list<TemporaryUploadedFile> */
    public array $uploads = [];

    /** The latest notice, for Notifies. */
    public ?string $status = null;

    public function boot(AdminAccess $access): void
    {
        $access->authorizeScreen('media.view');
    }

    public function mount(): void
    {
        if ($this->folder !== null && ! $this->folders()->exists($this->folder)) {
            $this->folder = null;
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'type', 'isUnused', 'isMissingAlt'], true)) {
            $this->page = 1;
        }
    }

    public function openFolder(?int $folder): void
    {
        $this->folder = $folder !== null && $this->folders()->exists($folder) ? $folder : null;
        $this->search = '';
        $this->page = 1;
        $this->isFolderFormOpen = false;
    }

    /** Redraws the list after the details dialog changed or deleted a file. */
    #[On('media-changed')]
    #[On('media-deleted')]
    public function refreshFiles(): void {}

    public function goToPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    /** Livewire hook: each file goes to the open folder through media.store. */
    public function updatedUploads(): void
    {
        abort_unless(app(AdminAccess::class)->allows('media.upload'), 403);

        $count = count($this->uploads);
        $isRefused = false;

        foreach ($this->uploads as $upload) {
            $isRefused = ! $this->storeUpload($upload) || $isRefused;
        }

        $this->uploads = [];

        // The dialog stays open while it shows a refused file.
        if (! $isRefused) {
            $this->notify(trans_choice('lynx-media::admin.library.uploaded_count', $count, ['count' => $count]));
            $this->dispatch('close-dialog-media-upload');
        }
    }

    public function render(): View
    {
        $query = app(LibraryQuery::class)->query(app(AdminAccess::class)->actor(), $this->filter());
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $this->page = min($this->page, $lastPage);
        $access = app(AdminAccess::class);
        $rows = array_values(array_filter($query->forPage($this->page, self::PAGE_SIZE)->get()->all(), fn (mixed $row): bool => $row instanceof stdClass));

        return view('lynx-media::livewire.library', [
            'files' => array_map(LibraryFile::fromRow(...), $rows),
            'altTexts' => $this->view === 'list' ? app(AltTexts::class)->statuses($rows) : [],
            'folders' => trim($this->search) === '' ? $this->folders()->children($this->folder) : [],
            'trail' => $this->folder === null ? [] : $this->folders()->trail($this->folder),
            'total' => $total,
            'lastPage' => $lastPage,
            'pages' => $this->pageLinks($lastPage),
            'isFiltered' => trim($this->search) !== '' || $this->type !== '' || $this->isUnused || $this->isMissingAlt,
            'canUpload' => $access->allows('media.upload'),
            'canManage' => $access->allows('media.manage'),
            'accept' => $this->accept(),
            'shrink' => $this->shrink(),
        ]);
    }

    /** Stores one upload; false when it was refused, with the reason under uploads. */
    private function storeUpload(TemporaryUploadedFile $upload): bool
    {
        $contents = $upload->get();

        if ($contents === false) {
            $this->addError('uploads', __('lynx-media::admin.unreadable', ['file' => $upload->getClientOriginalName()]));

            return false;
        }

        try {
            // The contents, never a path: no caller of media.store names a file on the server.
            lynx()->run(StoreMedia::class, array_filter(['base64' => base64_encode($contents), 'filename' => $upload->getClientOriginalName(), 'folder' => $this->folder], fn (mixed $value): bool => $value !== null));
        } catch (ValidationException $exception) {
            $this->addError('uploads', $upload->getClientOriginalName().': '.Value::string(collect($exception->errors())->flatten()->first()));

            return false;
        }

        return true;
    }

    /** The extensions an images or a files field takes by default, for the file picker. */
    /**
     * Library images are kept at an images field's default maximum: larger JPEG, PNG and WebP files
     * are scaled down in the browser first, so a phone's photo fits lynx-media.library.max_kb.
     *
     * @return array{maxWidth: int, maxHeight: int, quality: int}
     */
    private function shrink(): array
    {
        [$maxWidth, $maxHeight] = ImageLimits::maxSides([]);

        return ['maxWidth' => $maxWidth, 'maxHeight' => $maxHeight, 'quality' => ImageLimits::quality()];
    }

    private function accept(): string
    {
        $extensions = array_unique([...app(ImagesType::class)->extensions([]), ...app(FilesType::class)->extensions([])]);

        return implode(',', array_map(fn (string $extension): string => '.'.$extension, $extensions));
    }

    private function filter(): LibraryFilter
    {
        $type = in_array($this->type, LibraryFilter::TYPES, true) ? $this->type : '';

        return new LibraryFilter($this->folder, $this->search, $type, $this->isUnused, $this->isMissingAlt);
    }

    private function folders(): LibraryFolders
    {
        return app(LibraryFolders::class);
    }

    /**
     * The first, the last, and the pages around the current one; null marks a gap.
     *
     * @return list<int|null>
     */
    private function pageLinks(int $lastPage): array
    {
        $links = [];

        foreach (range(1, $lastPage) as $page) {
            if ($page === 1 || $page === $lastPage || abs($page - $this->page) <= self::PAGE_WINDOW) {
                $links[] = $page;
            } elseif (end($links) !== null) {
                $links[] = null;
            }
        }

        return $links;
    }
}
