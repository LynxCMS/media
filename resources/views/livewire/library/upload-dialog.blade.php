{{-- The upload dialog: files chosen or dropped go to the open folder, larger images scaled down first. It closes once every file is stored. --}}
<x-lynx-admin::ui.dialog id="media-upload" data-media-upload>
    <x-lynx-admin::ui.dialog-content class="w-full sm:max-w-lg">
        <x-lynx-admin::ui.dialog-header>
            <x-lynx-admin::ui.dialog-title>{{ __('lynx-media::admin.library.upload') }}</x-lynx-admin::ui.dialog-title>
            <x-lynx-admin::ui.dialog-description>{{ __('lynx-media::admin.library.upload_to', ['folder' => $trail === [] ? __('lynx-media::admin.library.main') : end($trail)['name']]) }}</x-lynx-admin::ui.dialog-description>
        </x-lynx-admin::ui.dialog-header>
        @include('lynx-media::livewire.partials.media-upload', ['model' => 'uploads', 'multiple' => true, 'shrink' => $shrink, 'isImages' => false])
        @error('uploads') <p data-error-for="uploads" role="alert" class="text-destructive text-sm">{{ $message }}</p> @enderror
    </x-lynx-admin::ui.dialog-content>
</x-lynx-admin::ui.dialog>
