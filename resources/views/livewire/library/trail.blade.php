{{-- Where the open folder sits, from the Main library down, and what managers can do with it. --}}
<div class="flex flex-wrap items-center gap-2">
    <nav aria-label="{{ __('lynx-media::admin.library.trail') }}" class="min-w-0">
        <ol class="flex flex-wrap items-center gap-1 text-sm">
            @if (trim($search) !== '')
                <li class="text-muted-foreground" data-media-trail="search">{{ __('lynx-media::admin.library.every_folder') }}</li>
            @else
                <li>
                    @if ($trail === [])
                        <span class="font-medium" aria-current="page" data-media-trail="main">{{ __('lynx-media::admin.library.main') }}</span>
                    @else
                        <button type="button" class="text-primary underline-offset-4 hover:underline" wire:click="openFolder(null)" data-media-trail="main">{{ __('lynx-media::admin.library.main') }}</button>
                    @endif
                </li>
                @foreach ($trail as $step)
                    <li aria-hidden="true" class="text-muted-foreground">/</li>
                    <li>
                        @if ($loop->last)
                            <span class="font-medium" aria-current="page">{{ $step['name'] }}</span>
                        @else
                            <button type="button" class="text-primary underline-offset-4 hover:underline" wire:click="openFolder({{ $step['id'] }})">{{ $step['name'] }}</button>
                        @endif
                    </li>
                @endforeach
            @endif
        </ol>
    </nav>
    @if (($canManage || $canUpload) && trim($search) === '')
        <span class="ms-auto flex flex-wrap gap-2">
            @if ($canManage)
                <x-lynx-admin::ui.button variant="outline" size="sm" type="button" wire:click="newFolder" data-media-new-folder>
                    <x-lucide-folder-plus class="size-4" aria-hidden="true" /> {{ __('lynx-media::admin.library.new_folder') }}
                </x-lynx-admin::ui.button>
            @endif
            @if ($canManage && $folder !== null)
                <x-lynx-admin::ui.button variant="outline" size="sm" type="button" wire:click="editFolder">{{ __('lynx-media::admin.library.rename_folder') }}</x-lynx-admin::ui.button>
                <x-lynx-admin::ui.button variant="outline" size="sm" type="button" wire:click="deleteFolder" wire:confirm="{{ __('lynx-media::admin.library.delete_folder_confirm') }}">{{ __('lynx-media::admin.library.delete_folder') }}</x-lynx-admin::ui.button>
            @endif
            @if ($canUpload)
                <x-lynx-admin::ui.button size="sm" type="button" x-on:click="$dispatch('open-dialog-media-upload')" data-media-upload-open>
                    <x-lucide-upload class="size-4" aria-hidden="true" /> {{ __('lynx-media::admin.library.upload') }}
                </x-lynx-admin::ui.button>
            @endif
        </span>
    @endif
</div>
