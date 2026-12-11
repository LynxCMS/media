{{-- A library video's poster and captions per language (ADR-0167): pages read them while they have none of their own. Each change is saved at once. --}}
<div class="grid gap-3 rounded-md border p-3" data-media-library-av>
    <p class="text-muted-foreground text-xs">{{ __('lynx-media::admin.library.av_help') }}</p>
    <div class="grid gap-2" data-media-library-poster>
        <span class="text-sm font-medium">{{ __('lynx-media::admin.video.poster') }}</span>
        @if ($av['poster'] !== null)
            <img src="{{ $av['poster'] }}" alt="" class="aspect-video w-full max-w-xs rounded-md object-cover">
        @endif
        @if ($canManage)
            <div class="flex flex-wrap gap-2">
                <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="pickPoster" data-media-library-pick-poster>{{ __('lynx-media::admin.video.choose_poster') }}</x-lynx-admin::ui.button>
                @if ($av['poster'] !== null)
                    <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="removePoster">{{ __('lynx-media::admin.video.remove_poster') }}</x-lynx-admin::ui.button>
                @endif
            </div>
        @endif
        @error('poster') <p role="alert" class="text-destructive text-sm">{{ $message }}</p> @enderror
    </div>
    <div class="grid gap-2" data-media-library-captions>
        <span class="text-sm font-medium">{{ __('lynx-media::admin.video.captions') }}</span>
        <ul class="grid gap-2 text-sm">
            @foreach ($languages as $option)
                @php($captionFile = $av['captions'][$option['code']] ?? null)
                <li class="flex flex-wrap items-center gap-2" data-media-library-captions-language="{{ $option['code'] }}">
                    <span class="w-24 shrink-0 font-medium">{{ $option['label'] }}</span>
                    @if ($captionFile !== null)
                        <span class="text-muted-foreground min-w-0 flex-1 truncate" title="{{ $captionFile }}">{{ $captionFile }}</span>
                        @if ($canManage)
                            <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="removeCaptions({{ Js::from($option['code']) }})" :aria-label="__('lynx-media::admin.video.remove_captions', ['language' => $option['label']])">{{ __('lynx-media::admin.remove') }}</x-lynx-admin::ui.button>
                        @endif
                    @else
                        <span class="text-muted-foreground flex-1">{{ __('lynx-media::admin.video.no_captions') }}</span>
                        @if ($canManage)
                            <label class="text-primary cursor-pointer underline-offset-4 hover:underline">
                                {{ __('lynx-media::admin.video.upload_captions') }}
                                <input type="file" accept=".vtt,text/vtt" class="sr-only" wire:model="captionUploads.{{ $option['code'] }}" aria-label="{{ __('lynx-media::admin.video.upload_captions_for', ['language' => $option['label']]) }}">
                            </label>
                        @endif
                    @endif
                </li>
                @error('captionUploads.'.$option['code']) <li role="alert" class="text-destructive text-sm">{{ $message }}</li> @enderror
            @endforeach
        </ul>
    </div>
</div>
