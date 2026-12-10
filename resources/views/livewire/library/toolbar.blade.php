{{-- Search (every folder), type, Unused, Missing alt text, and grid or list. --}}
<div class="flex flex-wrap items-end gap-3">
    <div class="grid gap-1 text-sm">
        <label for="media-search" class="text-muted-foreground">{{ __('lynx-media::admin.library.search') }}</label>
        <input id="media-search" type="search" class="blat-input w-56" wire:model.live.debounce.300ms="search" placeholder="{{ __('lynx-media::admin.library.search_placeholder') }}">
    </div>
    <div class="grid gap-1 text-sm">
        <label for="media-type" class="text-muted-foreground">{{ __('lynx-media::admin.library.type') }}</label>
        <select id="media-type" class="blat-select w-40" wire:model.live="type">
            <option value="">{{ __('lynx-media::admin.library.all_types') }}</option>
            @foreach (\LynxCms\Media\Library\LibraryFilter::TYPES as $option)
                <option value="{{ $option }}">{{ __('lynx-media::admin.library.type_'.$option) }}</option>
            @endforeach
        </select>
    </div>
    <label class="flex h-9 items-center gap-2 text-sm">
        <x-lynx-admin::ui.checkbox wire:model.live="isUnused" data-media-unused />
        <span>{{ __('lynx-media::admin.library.unused') }}</span>
    </label>
    <label class="flex h-9 items-center gap-2 text-sm">
        <x-lynx-admin::ui.checkbox wire:model.live="isMissingAlt" data-media-missing-alt />
        <span>{{ __('lynx-media::admin.library.missing_alt') }}</span>
    </label>
    <div class="ms-auto flex items-center gap-1" role="group" aria-label="{{ __('lynx-media::admin.library.view') }}">
        @foreach (\LynxCms\Media\Admin\Livewire\MediaLibrary::VIEWS as $option)
            <x-lynx-admin::ui.button size="icon-sm" type="button" :variant="$view === $option ? 'secondary' : 'ghost'" wire:click="$set('view', {{ Js::from($option) }})"
                aria-pressed="{{ $view === $option ? 'true' : 'false' }}" aria-label="{{ __('lynx-media::admin.library.view_'.$option) }}" title="{{ __('lynx-media::admin.library.view_'.$option) }}">
                <x-lynx-admin::ui.icon :name="$option === 'grid' ? 'layout-grid' : 'list'" class="size-4" aria-hidden="true" />
            </x-lynx-admin::ui.button>
        @endforeach
    </div>
</div>
