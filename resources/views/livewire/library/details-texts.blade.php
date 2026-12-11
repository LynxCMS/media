{{-- One language's alt text (images only), description and transcript (audio only) of a library file. --}}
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
    @if ($file->isAudio())
        {{-- Pages read it for each language they have no transcript in (ADR-0167). --}}
        <label class="grid gap-1 text-sm">
            <span class="font-medium">{{ __('lynx-media::admin.audio.transcript') }}</span>
            <span class="text-muted-foreground text-xs">{{ __('lynx-media::admin.library.transcript_help') }}</span>
            <textarea class="blat-textarea" rows="8" wire:model="transcript.{{ $language['code'] }}" @disabled(! $canManage) data-media-library-transcript="{{ $language['code'] }}"></textarea>
        </label>
    @endif
</div>
