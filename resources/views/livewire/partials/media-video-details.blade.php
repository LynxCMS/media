{{-- A video's poster, a library image, and its captions per language (ADR-0167), in its details. --}}
<div class="grid content-start gap-2" data-media-poster>
    <p class="text-sm font-medium">{{ __('lynx-media::admin.video.poster') }}</p>
    @php($libraryAv = $library[$item['file']] ?? [])
    @if (($item['poster'] ?? '') !== '')
        <img src="{{ app(\LynxCms\Media\MediaPaths::class)->url((string) $item['poster']) }}" alt="" class="aspect-video w-full rounded-md object-cover">
    @elseif (($libraryAv['poster'] ?? null) !== null)
        <img src="{{ $libraryAv['poster'] }}" alt="" class="aspect-video w-full rounded-md object-cover">
        <p class="text-muted-foreground text-xs">{{ __('lynx-media::admin.video.library_poster') }}</p>
    @else
        <p class="text-muted-foreground text-xs">{{ __('lynx-media::admin.video.poster_help') }}</p>
    @endif
    @unless ($disabled)
        <div class="flex flex-wrap gap-2">
            <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="pickPoster({{ Js::from($item['key']) }})" data-media-pick-poster>{{ __('lynx-media::admin.video.choose_poster') }}</x-lynx-admin::ui.button>
            @if (($item['poster'] ?? '') !== '')
                <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="removePoster({{ $index }})" data-media-remove-poster>{{ __('lynx-media::admin.video.remove_poster') }}</x-lynx-admin::ui.button>
            @endif
        </div>
    @endunless
</div>
<div class="grid content-start gap-2" data-media-captions>
    <p class="text-sm font-medium">{{ __('lynx-media::admin.video.captions') }}</p>
    <p class="text-muted-foreground text-xs">{{ __('lynx-media::admin.video.captions_help') }}</p>
    <ul class="grid gap-2 text-sm">
        @foreach ($languages as $option)
            @php($captionFile = (string) (($item['captions'] ?? [])[$option['code']] ?? ''))
            <li class="flex flex-wrap items-center gap-2" data-media-captions-language="{{ $option['code'] }}">
                <span class="w-24 shrink-0 font-medium">{{ $option['label'] }}</span>
                @if ($captionFile !== '')
                    <span class="text-muted-foreground min-w-0 flex-1 truncate" title="{{ basename($captionFile) }}">{{ basename($captionFile) }}</span>
                    @unless ($disabled)
                        <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="removeCaptions({{ $index }}, {{ Js::from($option['code']) }})" :aria-label="__('lynx-media::admin.video.remove_captions', ['language' => $option['label']])">{{ __('lynx-media::admin.remove') }}</x-lynx-admin::ui.button>
                    @endunless
                @else
                    @if (($libraryAv['captions'][$option['code']] ?? null) !== null)
                        <span class="text-muted-foreground min-w-0 flex-1 truncate" data-media-library-caption="{{ $option['code'] }}">{{ __('lynx-media::admin.video.library_captions', ['file' => $libraryAv['captions'][$option['code']]]) }}</span>
                    @else
                        <span class="text-muted-foreground flex-1">{{ __('lynx-media::admin.video.no_captions') }}</span>
                    @endif
                    @unless ($disabled)
                        <label class="text-primary cursor-pointer underline-offset-4 hover:underline">
                            {{ __('lynx-media::admin.video.upload_captions') }}
                            <input type="file" accept=".vtt,text/vtt" class="sr-only" wire:model="captionUploads.{{ $item['key'] }}.{{ $option['code'] }}" aria-label="{{ __('lynx-media::admin.video.upload_captions_for', ['language' => $option['label']]) }}">
                        </label>
                    @endunless
                @endif
            </li>
            @error('captionUploads.'.$item['key'].'.'.$option['code']) <li role="alert" class="text-destructive text-sm">{{ $message }}</li> @enderror
        @endforeach
    </ul>
</div>
