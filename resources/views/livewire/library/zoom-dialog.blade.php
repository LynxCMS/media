{{-- An image at full size, opened by a zoom button in the grid or the list (zoom, on the screen's root). --}}
<x-lynx-admin::ui.dialog id="media-zoom" data-media-viewer>
    <x-lynx-admin::ui.dialog-content class="w-max max-w-[calc(100vw-2rem)] gap-3 p-3 sm:max-w-[calc(100vw-4rem)]">
        <x-lynx-admin::ui.dialog-title class="truncate pe-8 text-sm" x-text="zoom.name" />
        <img :src="zoom.url" :alt="zoom.name" class="max-h-[calc(100vh-8rem)] max-w-full justify-self-center object-contain">
    </x-lynx-admin::ui.dialog-content>
</x-lynx-admin::ui.dialog>
