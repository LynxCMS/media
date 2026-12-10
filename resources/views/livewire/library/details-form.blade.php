{{-- A library file's details, or for a page file a link to the page that keeps them; the folder for both. --}}
<form wire:submit="save" class="grid content-start gap-4">
    @if ($file->isPageFile)
        <div class="bg-muted/50 grid gap-2 rounded-md p-3 text-sm" data-media-edit-on-page>
            <p>{{ __('lynx-media::admin.library.page_file') }}</p>
            <x-lynx-admin::ui.button variant="outline" size="sm" :href="$pageUrl" class="justify-self-start">{{ __('lynx-media::admin.library.edit_on_page') }}</x-lynx-admin::ui.button>
        </div>
    @else
        <div class="grid gap-3" data-media-texts>
            @foreach ($languages as $language)
                @php($suffix = count($languages) > 1 ? ' ('.$language['label'].')' : '')
                @if ($file->isImage())
                    <label class="grid gap-1 text-sm">
                        <span class="font-medium">{{ __('lynx-media::admin.alt') }}{{ $suffix }}</span>
                        <input type="text" class="blat-input" wire:model="alt.{{ $language['code'] }}" maxlength="1000" @disabled(! $canManage)>
                    </label>
                @endif
                <label class="grid gap-1 text-sm">
                    <span class="font-medium">{{ __('lynx-media::admin.description') }}{{ $suffix }}</span>
                    <textarea class="blat-textarea" rows="2" wire:model="description.{{ $language['code'] }}" maxlength="1000" @disabled(! $canManage)></textarea>
                </label>
            @endforeach
            @if ($file->isImage())
                <label class="flex items-start gap-2 text-sm">
                    <x-lynx-admin::ui.switch wire:model="isDecorative" :disabled="! $canManage" />
                    <span class="grid gap-0.5"><span class="font-medium">{{ __('lynx-media::admin.decorative') }}</span><span class="text-muted-foreground text-xs">{{ __('lynx-media::admin.decorative_help') }}</span></span>
                </label>
            @endif
            <label class="grid gap-1 text-sm">
                <span class="font-medium">{{ __('lynx-media::admin.tags') }}</span>
                <input type="text" class="blat-input" wire:model="tags" placeholder="{{ __('lynx-media::admin.tags_placeholder') }}" @disabled(! $canManage)>
            </label>
        </div>
    @endif
    <label class="grid gap-1 text-sm">
        <span class="font-medium">{{ __('lynx-media::admin.library.folder') }}</span>
        <select class="blat-select" wire:model="folder" @disabled(! $canManage)>
            <option value="">{{ __('lynx-media::admin.library.main') }}</option>
            @foreach ($folders as $option)
                <option value="{{ $option['id'] }}">{{ str_repeat('— ', $option['depth'] + 1) }}{{ $option['name'] }}</option>
            @endforeach
        </select>
    </label>
    @foreach ($errors->all() as $message)
        <p role="alert" class="text-destructive text-sm">{{ $message }}</p>
    @endforeach
    @if ($canManage)
        <x-lynx-admin::ui.button type="submit" size="sm" class="justify-self-start">{{ __('lynx-media::admin.library.save') }}</x-lynx-admin::ui.button>
    @endif
</form>
