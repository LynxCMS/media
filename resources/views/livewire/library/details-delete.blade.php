{{-- Delete: a plain confirmation for an unused file; for a used one, the typed word first (ADR-0163). --}}
@php($isUsed = $usedIn['pages'] !== [] || $usedIn['hidden'] > 0)
<section class="grid gap-2 border-t pt-5" aria-label="{{ __('lynx-media::admin.library.delete') }}" data-media-delete>
    @if ($isUsed)
        <p class="text-muted-foreground text-sm">{{ __('lynx-media::admin.library.delete_used_help', ['word' => \LynxCms\Media\Admin\Livewire\MediaDetails::CONFIRM_WORD]) }}</p>
        <div class="flex flex-wrap items-center gap-2" x-data="{ typed: '' }">
            <label for="media-delete-word" class="sr-only">{{ __('lynx-media::admin.library.type_word', ['word' => \LynxCms\Media\Admin\Livewire\MediaDetails::CONFIRM_WORD]) }}</label>
            <input id="media-delete-word" type="text" class="blat-input w-40 font-mono" wire:model="confirmation" x-model="typed" autocomplete="off" spellcheck="false"
                   @error('confirmation') aria-invalid="true" aria-describedby="media-delete-error" @enderror>
            <x-lynx-admin::ui.button variant="destructive" size="sm" type="button" wire:click="delete" x-bind:disabled="typed.trim() !== {{ Js::from(\LynxCms\Media\Admin\Livewire\MediaDetails::CONFIRM_WORD) }}">{{ __('lynx-media::admin.library.delete') }}</x-lynx-admin::ui.button>
        </div>
    @else
        <x-lynx-admin::ui.button variant="destructive" size="sm" type="button" class="justify-self-start" wire:click="delete" wire:confirm="{{ __('lynx-media::admin.library.delete_confirm', ['file' => $file->name]) }}">{{ __('lynx-media::admin.library.delete') }}</x-lynx-admin::ui.button>
    @endif
    @error('confirmation') <p id="media-delete-error" data-error-for="confirmation" role="alert" class="text-destructive text-sm">{{ $message }}</p> @enderror
</section>
