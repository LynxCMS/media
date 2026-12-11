{{-- Choose from library (LibraryPicker): search, folders, the files the field takes as tiles to select, the pager, and Add. --}}
<div class="grid gap-3" data-library-picker>
    <div class="flex flex-wrap items-end gap-3">
        <div class="grid gap-1 text-sm">
            <label for="picker-search-{{ $this->getId() }}" class="text-muted-foreground">{{ __('lynx-media::admin.library.search') }}</label>
            <input id="picker-search-{{ $this->getId() }}" type="search" class="blat-input w-56" wire:model.live.debounce.300ms="search" placeholder="{{ __('lynx-media::admin.library.search_placeholder') }}">
        </div>
        @include('lynx-media::livewire.library.trail', ['canManage' => false, 'canUpload' => false])
    </div>

    @if ($folders !== [])
        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4" aria-label="{{ __('lynx-media::admin.library.folders') }}">
            @foreach ($folders as $child)
                <li wire:key="picker-folder-{{ $child['id'] }}">
                    <button type="button" wire:click="openFolder({{ $child['id'] }})" data-picker-folder="{{ $child['id'] }}"
                            class="bg-card hover:bg-muted/50 focus-visible:ring-ring flex w-full items-center gap-2 rounded-md border px-3 py-2 text-start text-sm focus-visible:ring-2 focus-visible:outline-none">
                        <x-lucide-folder class="text-muted-foreground size-4 shrink-0" aria-hidden="true" />
                        <span class="truncate">{{ $child['name'] }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($files === [])
        <p class="text-muted-foreground text-sm" data-picker-empty>{{ __('lynx-media::admin.picker.none') }}</p>
    @else
        <ul class="grid max-h-[50vh] grid-cols-3 gap-2 overflow-y-auto p-0.5 sm:grid-cols-4 lg:grid-cols-6" aria-label="{{ __('lynx-media::admin.library.files') }}">
            @foreach ($files as $file)
                @php
                    $isSelected = in_array($file->id, $selected, true);
                @endphp
                <li wire:key="picker-file-{{ $file->id }}" data-picker-file="{{ $file->id }}">
                    <button type="button" wire:click="toggle({{ $file->id }})" aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            aria-label="{{ __('lynx-media::admin.picker.select', ['file' => $file->name]) }}"
                            @class(['bg-card focus-visible:ring-ring relative block w-full overflow-hidden rounded-md border text-start focus-visible:ring-2 focus-visible:outline-none', 'border-primary ring-primary ring-2' => $isSelected])>
                        @if ($file->thumbnail !== null)
                            <img src="{{ $file->thumbnail }}" alt="" class="bg-muted aspect-square w-full object-cover" loading="lazy">
                        @else
                            <span class="bg-muted flex aspect-square items-center justify-center text-sm font-medium">{{ $file->extension() }}</span>
                        @endif
                        <span class="block truncate p-1.5 text-xs" title="{{ $file->name }}">{{ $file->name }}</span>
                        @if ($isSelected)
                            <span class="bg-primary text-primary-foreground absolute top-1.5 right-1.5 grid size-5 place-items-center rounded-full" aria-hidden="true">
                                <x-lucide-check class="size-3.5" />
                            </span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($lastPage > 1)
        @include('lynx-media::livewire.library.pager')
    @endif

    <div class="flex flex-wrap items-center justify-end gap-3 border-t pt-3">
        @if ($remaining > 0 && $kind !== 'poster')
            <p class="text-muted-foreground me-auto text-sm" data-picker-limit>{{ trans_choice('lynx-media::admin.picker.limit', $remaining, ['count' => $remaining]) }}</p>
        @endif
        <x-lynx-admin::ui.button type="button" wire:click="choose" :disabled="$selected === []" data-picker-add>
            {{ $kind === 'poster' ? __('lynx-media::admin.video.use_poster') : trans_choice('lynx-media::admin.picker.add', count($selected), ['count' => count($selected)]) }}
        </x-lynx-admin::ui.button>
    </div>
</div>
