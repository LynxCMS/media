{{-- The library's details dialog (MediaDetails): facts, details, Used in and Delete for the file opened, and its image at full size. --}}
<div>
    <x-lynx-admin::ui.dialog id="media-details">
        <x-lynx-admin::ui.dialog-content class="max-h-[calc(100vh-2rem)] w-full overflow-y-auto sm:max-w-3xl">
            @if ($file !== null)
                <div class="grid gap-5" data-media-details="{{ $file->id }}" wire:key="details-{{ $file->id }}">
                    <x-lynx-admin::ui.dialog-header>
                        <x-lynx-admin::ui.dialog-title class="truncate pe-8">{{ $file->name }}</x-lynx-admin::ui.dialog-title>
                    </x-lynx-admin::ui.dialog-header>
                    <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
                        @include('lynx-media::livewire.library.details-facts')
                        @include('lynx-media::livewire.library.details-form')
                    </div>
                    @include('lynx-media::livewire.library.details-used-in')
                    @if ($canDelete)
                        @include('lynx-media::livewire.library.details-delete')
                    @endif
                </div>
            @endif
        </x-lynx-admin::ui.dialog-content>
    </x-lynx-admin::ui.dialog>

    {{-- After the details dialog, so it opens on top of it. --}}
    @if ($file !== null && $file->isImage())
        <x-lynx-admin::ui.dialog id="media-details-zoom" data-media-details-viewer>
            <x-lynx-admin::ui.dialog-content class="w-max max-w-[calc(100vw-2rem)] gap-3 p-3 sm:max-w-[calc(100vw-4rem)]">
                <x-lynx-admin::ui.dialog-title class="truncate pe-8 text-sm">{{ $file->name }}</x-lynx-admin::ui.dialog-title>
                <img src="{{ $file->url }}" alt="{{ $file->name }}" class="max-h-[calc(100vh-8rem)] max-w-full justify-self-center object-contain">
            </x-lynx-admin::ui.dialog-content>
        </x-lynx-admin::ui.dialog>
    @endif
</div>
