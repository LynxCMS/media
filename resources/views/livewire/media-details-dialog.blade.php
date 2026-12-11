{{-- The library's details dialog (MediaDetails): facts and details in one tab, Used in and Delete in another, and its image at full size. --}}
<div>
    <x-lynx-admin::ui.dialog id="media-details">
        <x-lynx-admin::ui.dialog-content class="max-h-[calc(100vh-2rem)] w-full overflow-y-auto sm:max-w-3xl">
            @if ($file !== null)
                <div class="grid gap-5" data-media-details="{{ $file->id }}" wire:key="details-{{ $file->id }}">
                    <x-lynx-admin::ui.dialog-header>
                        <x-lynx-admin::ui.dialog-title class="truncate pe-8">{{ $file->name }}</x-lynx-admin::ui.dialog-title>
                    </x-lynx-admin::ui.dialog-header>
                    @include('lynx-media::livewire.library.details-tabs')
                </div>
            @endif
        </x-lynx-admin::ui.dialog-content>
    </x-lynx-admin::ui.dialog>

    {{-- After the details dialog, so they open on top of it. --}}
    @if ($av !== null && $canManage)
        <x-lynx-admin::ui.dialog id="media-details-poster" data-media-details-poster-picker>
            <x-lynx-admin::ui.dialog-content class="max-w-[calc(100vw-2rem)] gap-3 sm:max-w-4xl">
                <x-lynx-admin::ui.dialog-header>
                    <x-lynx-admin::ui.dialog-title>{{ __('lynx-media::admin.video.poster_title') }}</x-lynx-admin::ui.dialog-title>
                </x-lynx-admin::ui.dialog-header>
                @if ($isPickingPoster)
                    <livewire:lynx-media.picker field="" kind="poster" :owner="\LynxCms\Media\Admin\Livewire\MediaDetails::POSTER_OWNER" :remaining="1" :wire:key="'details-poster-'.$file->id" />
                @endif
            </x-lynx-admin::ui.dialog-content>
        </x-lynx-admin::ui.dialog>
    @endif
    @if ($file !== null && $file->isImage())
        <x-lynx-admin::ui.dialog id="media-details-zoom" data-media-details-viewer>
            <x-lynx-admin::ui.dialog-content class="w-max max-w-[calc(100vw-2rem)] gap-3 p-3 sm:max-w-[calc(100vw-4rem)]">
                <x-lynx-admin::ui.dialog-title class="truncate pe-8 text-sm">{{ $file->name }}</x-lynx-admin::ui.dialog-title>
                <img src="{{ $file->url }}" alt="{{ $file->name }}" class="max-h-[calc(100vh-8rem)] max-w-full justify-self-center object-contain">
            </x-lynx-admin::ui.dialog-content>
        </x-lynx-admin::ui.dialog>
    @endif
</div>
