{{-- Adds a folder inside the open one, or renames the open one. --}}
<form wire:submit="saveFolder" class="bg-card flex flex-wrap items-end gap-2 rounded-md border p-3" data-media-folder-form>
    <div class="grid gap-1 text-sm">
        <label for="media-folder-name" class="font-medium">{{ __($isRenaming ? 'lynx-media::admin.library.rename_folder' : 'lynx-media::admin.library.new_folder') }}</label>
        <input id="media-folder-name" type="text" class="blat-input w-64" wire:model="folderName" maxlength="120" required autofocus
               @error('folderName') aria-invalid="true" aria-describedby="media-folder-error" @enderror>
    </div>
    <x-lynx-admin::ui.button size="sm" type="submit">{{ __('lynx-media::admin.library.save_folder') }}</x-lynx-admin::ui.button>
    <x-lynx-admin::ui.button size="sm" variant="ghost" type="button" wire:click="$set('isFolderFormOpen', false)">{{ __('lynx-media::admin.close') }}</x-lynx-admin::ui.button>
    @error('folderName') <p id="media-folder-error" data-error-for="folderName" role="alert" class="text-destructive w-full text-sm">{{ $message }}</p> @enderror
</form>
