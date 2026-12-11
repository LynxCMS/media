<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use LynxCms\Admin\AdminAccess;
use LynxCms\Admin\Editor\FieldAddress;
use LynxCms\Admin\Editor\LocalizedForm;
use LynxCms\Admin\Livewire\Concerns\Notifies;
use LynxCms\Core\Fields\FieldRegistry;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Actions\DeleteMedia;
use LynxCms\Media\Actions\UpdateMedia;
use LynxCms\Media\Admin\LibraryFile;
use LynxCms\Media\Admin\Livewire\Concerns\EditsLibraryAv;
use LynxCms\Media\Admin\UsedIn;
use LynxCms\Media\Library\LibraryFolders;
use LynxCms\Media\Library\LibraryRows;
use LynxCms\Media\Library\MediaAccess;
use stdClass;

/**
 * The library's details dialog (ADR-0162, ADR-0163): a file's facts and address; for a library
 * file its alt text and description per language, tags, decorative switch and folder; for a page
 * file a link to its page and its folder; where it is used; and Delete. A file pages use is deleted
 * only after the editor types CONFIRM_WORD, the same in every language.
 *
 * @internal
 */
final class MediaDetails extends Component
{
    use EditsLibraryAv;
    use Notifies;
    use WithFileUploads;

    public const string CONFIRM_WORD = 'DELETE';

    public ?int $mediaId = null;

    /** @var array<string, string> alt text by language code */
    public array $alt = [];

    /** @var array<string, string> description by language code */
    public array $description = [];

    /** @var array<string, string> an audio file's transcript by language code (ADR-0167) */
    public array $transcript = [];

    public string $tags = '';

    public bool $isDecorative = false;

    /** @var array{x: int, y: int, zoom: int} a library image's focus point, in percent */
    public array $focus = ['x' => 50, 'y' => 50, 'zoom' => 0];

    public ?int $folder = null;

    /** What the editor typed to delete a used file. */
    public string $confirmation = '';

    /** The latest notice, for Notifies. */
    public ?string $status = null;

    public function boot(AdminAccess $access): void
    {
        $access->authorizeScreen('media.view');
    }

    #[On('media-open')]
    public function open(int $id): void
    {
        $this->resetErrorBag();
        $this->reset('alt', 'description', 'transcript', 'tags', 'isDecorative', 'focus', 'folder', 'confirmation', 'captionUploads');
        $row = $this->visibleRow($id);
        $this->mediaId = $row === null ? null : $id;

        if ($row !== null) {
            $this->fillFrom($row);
            $this->dispatch('open-dialog-media-details');
        }
    }

    /** Sets the focus point where the editor clicked the preview, in percent; Save stores it. */
    public function setFocus(int|float $x, int|float $y): void
    {
        $this->focus = ['x' => $this->percent($x), 'y' => $this->percent($y), 'zoom' => $this->focus['zoom']];
    }

    public function save(): void
    {
        $this->resetErrorBag();
        $row = $this->mediaId === null ? null : $this->visibleRow($this->mediaId);

        if ($row === null) {
            return;
        }

        $input = ['id' => $this->mediaId, 'folder' => $this->folder];

        if ($row->home_page_id === null) {
            $input += ['alt' => $this->alt, 'description' => $this->description, 'tags' => $this->tags, 'decorative' => $this->isDecorative, 'focus' => $this->focus];
            $input += str_starts_with(Value::string($row->mime), 'audio/') ? ['transcript' => $this->transcript] : [];
        }

        try {
            lynx()->run(UpdateMedia::class, $input);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->notify(__('lynx-media::admin.library.saved'));
        $this->dispatch('media-changed');
    }

    public function delete(): void
    {
        $this->resetErrorBag('confirmation');

        if ($this->mediaId === null) {
            return;
        }

        $isUsed = app(LibraryRows::class)->isUsed($this->mediaId);

        if ($isUsed && trim($this->confirmation) !== self::CONFIRM_WORD) {
            $this->addError('confirmation', __('lynx-media::admin.library.type_word', ['word' => self::CONFIRM_WORD]));

            return;
        }

        try {
            lynx()->run(DeleteMedia::class, ['id' => $this->mediaId, 'confirm_used' => $isUsed]);
        } catch (ValidationException $exception) {
            $this->addError('confirmation', Value::string(collect($exception->errors())->flatten()->first()));

            return;
        }

        $this->mediaId = null;
        $this->notify(__('lynx-media::admin.library.deleted'));
        $this->dispatch('close-dialog-media-details');
        $this->dispatch('media-deleted');
    }

    public function render(): View
    {
        $row = $this->mediaId === null ? null : $this->visibleRow($this->mediaId);
        $access = app(AdminAccess::class);

        return view('lynx-media::livewire.media-details-dialog', [
            'file' => $row === null ? null : LibraryFile::fromRow($row),
            'av' => $row === null || $row->home_page_id !== null || ! str_starts_with(Value::string($row->mime), 'video/') ? null : $this->avDetails(Value::string($row->path)),
            'usedIn' => $row === null ? ['pages' => [], 'hidden' => 0] : app(UsedIn::class)->of($access->actor(), Value::int($row->id)),
            'pageUrl' => $row?->home_page_id === null ? null : FieldAddress::url(Value::int($row->home_page_id), $this->homeField(Value::int($row->id))),
            'languages' => LocalizedForm::languages(),
            'folders' => app(LibraryFolders::class)->tree(),
            'canManage' => $access->allows('media.manage'),
            'canDelete' => $access->allows('media.delete'),
        ]);
    }

    private function visibleRow(int $id): ?stdClass
    {
        $row = app(LibraryRows::class)->find($id);

        return $row !== null && app(MediaAccess::class)->canSee(app(AdminAccess::class)->actor(), $row) ? $row : null;
    }

    private function fillFrom(stdClass $row): void
    {
        $this->folder = $row->folder_id === null ? null : Value::int($row->folder_id);
        $this->tags = implode(', ', Value::strings(json_decode(Value::string($row->tags ?? '[]'), true)));
        $this->isDecorative = (bool) $row->is_decorative;
        $focus = Value::map(json_decode(Value::string($row->focus ?? ''), true));
        $this->focus = ['x' => $this->percent(Value::int($focus['x'] ?? 50)), 'y' => $this->percent(Value::int($focus['y'] ?? 50)), 'zoom' => Value::int($focus['zoom'] ?? 0)];
        $codes = lynx()->languages->all()->mapWithKeys(fn ($language): array => [(int) $language->id => (string) $language->code])->all();

        foreach (app(LibraryRows::class)->texts(Value::int($row->id)) as $languageId => $text) {
            $code = $codes[$languageId] ?? null;

            if ($code !== null) {
                $this->alt[$code] = $text['alt'];
                $this->description[$code] = $text['description'];
                $this->transcript[$code] = $text['transcript'];
            }
        }
    }

    private function percent(int|float $value): int
    {
        return max(0, min(100, (int) round($value)));
    }

    /** The field of the uploading page that holds a page file, for Edit on page. */
    private function homeField(int $mediaId): string
    {
        $fieldId = app(LibraryRows::class)->firstFieldId($mediaId);

        return $fieldId === null ? '' : (app(FieldRegistry::class)->find($fieldId)->name ?? '');
    }
}
