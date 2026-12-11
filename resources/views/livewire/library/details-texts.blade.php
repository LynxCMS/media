{{-- One language's alt text (images only) and description of a library file. --}}
<div class="grid gap-3">
    @if ($file->isImage())
        <label class="grid gap-1 text-sm">
            <span class="font-medium">{{ __('lynx-media::admin.alt') }}</span>
            <input type="text" class="blat-input" wire:model="alt.{{ $language['code'] }}" maxlength="1000" @disabled(! $canManage)>
        </label>
    @endif
    <label class="grid gap-1 text-sm">
        <span class="font-medium">{{ __('lynx-media::admin.description') }}</span>
        <textarea class="blat-textarea" rows="2" wire:model="description.{{ $language['code'] }}" maxlength="1000" @disabled(! $canManage)></textarea>
    </label>
</div>
