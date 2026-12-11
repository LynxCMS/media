{{-- A list of the field's files ($shown: index => form item), sortable by drag or the arrow buttons. --}}
<ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" @unless ($disabled) wire:sort="sort" @endunless>
    @foreach ($shown as $index => $item)
        @if ($editing === $item['key'])
            {{-- The details take the card's place, across the row, until closed. --}}
            <li wire:key="file-{{ $item['key'] }}" wire:sort:item="{{ $item['key'] }}" data-item-key="{{ $item['key'] }}" class="col-span-full">
                @include('lynx-media::livewire.partials.media-details')
            </li>
            @continue
        @endif
        @php($url = app(\LynxCms\Media\MediaPaths::class)->url((string) $item['file']))
        <li wire:key="file-{{ $item['key'] }}" wire:sort:item="{{ $item['key'] }}" data-item-key="{{ $item['key'] }}" @class(['bg-card overflow-hidden rounded-md border', 'opacity-50' => ! ($item['enabled'] ?? true)])>
            @if ($isImages)
                <div @class(['relative aspect-[4/3] bg-muted', 'cursor-grab active:cursor-grabbing' => ! $disabled]) @unless ($disabled) wire:sort:handle title="{{ __('lynx-media::admin.drag') }}" @endunless>
                    <img src="{{ $url }}" alt="" class="size-full object-cover" style="object-position: {{ ($item['focus'] ?? $library[$item['file']]['focus'] ?? [])['x'] ?? 50 }}% {{ ($item['focus'] ?? $library[$item['file']]['focus'] ?? [])['y'] ?? 50 }}%" loading="lazy">
                    @php($name = (string) $item['name'])
                    <button type="button" wire:sort:ignore data-media-zoom
                            class="bg-background/85 text-foreground hover:bg-background focus-visible:ring-ring absolute top-1.5 right-1.5 grid size-7 place-items-center rounded-md shadow-sm focus-visible:ring-2 focus-visible:outline-none"
                            x-on:click="zoom = { url: {{ Js::from($url) }}, name: {{ Js::from($name) }}, video: false }; $dispatch('open-dialog-{{ $zoomDialog }}')"
                            aria-label="{{ __('lynx-media::admin.zoom', ['file' => $name]) }}" title="{{ __('lynx-media::admin.zoom', ['file' => $name]) }}">
                        <x-lucide-zoom-in class="size-4" aria-hidden="true" />
                    </button>
                </div>
            @elseif ($isVideos)
                {{-- The poster, or the video's first frame (#t=0.1) where it has none; the button plays it in the field's dialog. --}}
                @php($name = (string) $item['name'])
                <div @class(['relative aspect-[4/3] bg-muted', 'cursor-grab active:cursor-grabbing' => ! $disabled]) @unless ($disabled) wire:sort:handle title="{{ __('lynx-media::admin.drag') }}" @endunless>
                    @if (($item['poster'] ?? '') !== '')
                        <img src="{{ app(\LynxCms\Media\MediaPaths::class)->url((string) $item['poster']) }}" alt="" class="size-full object-cover" loading="lazy">
                    @elseif (($library[$item['file']]['poster'] ?? null) !== null)
                        {{-- The library file's poster, which the page shows while it has none of its own (ADR-0167). --}}
                        <img src="{{ $library[$item['file']]['poster'] }}" alt="" class="size-full object-cover" loading="lazy" data-media-library-poster>
                    @else
                        <video src="{{ $url }}#t=0.1" preload="metadata" muted playsinline class="pointer-events-none size-full object-cover" aria-hidden="true" data-media-first-frame></video>
                    @endif
                    <button type="button" wire:sort:ignore data-media-play
                            class="bg-background/85 text-foreground hover:bg-background focus-visible:ring-ring absolute inset-0 m-auto grid size-10 place-items-center rounded-full shadow-sm focus-visible:ring-2 focus-visible:outline-none"
                            x-on:click="zoom = { url: {{ Js::from($url) }}, name: {{ Js::from($name) }}, video: true, key: {{ Js::from($item['key']) }} }; $dispatch('open-dialog-{{ $zoomDialog }}')"
                            aria-label="{{ __('lynx-media::admin.video.play', ['file' => $name]) }}" title="{{ __('lynx-media::admin.video.play', ['file' => $name]) }}">
                        <x-lucide-play class="size-5" aria-hidden="true" />
                    </button>
                </div>
            @elseif ($isAudio)
                {{-- The button plays the audio in the field's dialog. --}}
                @php($name = (string) $item['name'])
                <div @class(['relative aspect-[4/3] bg-muted', 'cursor-grab active:cursor-grabbing' => ! $disabled]) @unless ($disabled) wire:sort:handle title="{{ __('lynx-media::admin.drag') }}" @endunless>
                    <button type="button" wire:sort:ignore data-media-play
                            class="bg-background/85 text-foreground hover:bg-background focus-visible:ring-ring absolute inset-0 m-auto grid size-10 place-items-center rounded-full shadow-sm focus-visible:ring-2 focus-visible:outline-none"
                            x-on:click="zoom = { url: {{ Js::from($url) }}, name: {{ Js::from($name) }}, video: false, audio: true }; $dispatch('open-dialog-{{ $zoomDialog }}')"
                            aria-label="{{ __('lynx-media::admin.audio.play', ['file' => $name]) }}" title="{{ __('lynx-media::admin.audio.play', ['file' => $name]) }}">
                        <x-lucide-play class="size-5" aria-hidden="true" />
                    </button>
                </div>
            @else
                <div @class(['flex aspect-[4/3] items-center justify-center bg-muted p-3 text-center text-sm font-medium', 'cursor-grab active:cursor-grabbing' => ! $disabled]) @unless ($disabled) wire:sort:handle title="{{ __('lynx-media::admin.drag') }}" @endunless>
                    {{ strtoupper(pathinfo((string) $item['file'], PATHINFO_EXTENSION)) }}
                </div>
            @endif
            <div class="grid gap-1 p-2 text-xs">
                <span class="truncate font-medium" title="{{ (string) $item['name'] }}">{{ (string) $item['name'] }}</span>
                <span class="text-muted-foreground">{{ $isImages ? ($item['width'] ?? 0).' × '.($item['height'] ?? 0).' · ' : '' }}{{ \LynxCms\Core\Support\LocalizedNumber::fileSize((int) ($item['bytes'] ?? 0)) }}</span>
                @if ($isAudio && array_filter((array) ($item['transcript'] ?? [])) === [] && array_filter($library[$item['file']]['transcript'] ?? []) === [])
                    <span class="text-destructive flex items-center gap-1" data-media-no-transcript><x-lucide-file-x class="size-3.5" aria-hidden="true" />{{ __('lynx-media::admin.audio.no_transcript') }}</span>
                @endif
                @if ($isVideos && array_filter((array) ($item['captions'] ?? [])) === [] && ($library[$item['file']]['captions'] ?? []) === [])
                    <span class="text-destructive flex items-center gap-1" data-media-no-captions><x-lucide-captions-off class="size-3.5" aria-hidden="true" />{{ __('lynx-media::admin.video.no_captions') }}</span>
                @endif
                @unless ($disabled)
                    <span class="flex flex-wrap gap-2">
                        <button type="button" class="text-primary underline-offset-4 hover:underline" wire:click="$set('editing', {{ ($editing === $item['key']) ? 'null' : Js::from($item['key']) }})">{{ __($editing === $item['key'] ? 'lynx-media::admin.close' : 'lynx-media::admin.edit') }}</button>
                        <button type="button" class="text-primary underline-offset-4 hover:underline" wire:click="toggle({{ $index }})">{{ __(($item['enabled'] ?? true) ? 'lynx-media::admin.hide' : 'lynx-media::admin.show') }}</button>
                        <button type="button" class="text-destructive underline-offset-4 hover:underline" wire:click="remove({{ $index }})">{{ __('lynx-media::admin.remove') }}</button>
                        @if (count($shown) > 1)
                            <span class="ms-auto flex gap-1">
                                <button type="button" class="text-muted-foreground hover:text-foreground disabled:opacity-30" wire:click="move({{ $index }}, -1)" @disabled($loop->first) aria-label="{{ __('lynx-media::admin.move_earlier', ['file' => (string) $item['name']]) }}"><x-lucide-arrow-left class="size-3.5" aria-hidden="true" /></button>
                                <button type="button" class="text-muted-foreground hover:text-foreground disabled:opacity-30" wire:click="move({{ $index }}, 1)" @disabled($loop->last) aria-label="{{ __('lynx-media::admin.move_later', ['file' => (string) $item['name']]) }}"><x-lucide-arrow-right class="size-3.5" aria-hidden="true" /></button>
                            </span>
                        @endif
                    </span>
                @endunless
            </div>
        </li>
    @endforeach
</ul>
@if (! $disabled && count($shown) > 1)
    <p class="text-muted-foreground -mt-1 text-xs">{{ __('lynx-media::admin.drag_hint') }}</p>
@endif
