{{--
    The preview and what the file is: type, size, dimensions, upload date and its address. An image
    zooms to full size; a library image's focus point is set by clicking it, and saved with Save.
    Video and audio play with the browser's controls, loading only their metadata until played, and
    stop when the dialog closes.
--}}
<div class="grid content-start gap-3">
    @if ($file->isImage())
        @php($canFocus = $canManage && ! $file->isPageFile)
        <div class="grid gap-1">
            <div class="bg-muted flex justify-center rounded-md">
                <div class="relative w-fit">
                    <img src="{{ $file->url }}" alt="" @class(['block max-h-80 max-w-full rounded-md', 'cursor-crosshair' => $canFocus])
                         @if ($canFocus) data-media-focus x-on:click="const r = $el.getBoundingClientRect(); $wire.setFocus((($event.clientX - r.left) / r.width) * 100, (($event.clientY - r.top) / r.height) * 100)" @endif>
                    @if ($canFocus)
                        <span class="bg-primary/70 pointer-events-none absolute size-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white shadow" style="left: {{ $focus['x'] }}%; top: {{ $focus['y'] }}%"></span>
                    @endif
                    <button type="button" data-media-zoom="{{ $file->id }}"
                            class="bg-background/85 text-foreground hover:bg-background focus-visible:ring-ring absolute top-1.5 right-1.5 grid size-7 place-items-center rounded-md shadow-sm focus-visible:ring-2 focus-visible:outline-none"
                            x-on:click.stop="$dispatch('open-dialog-media-details-zoom')"
                            aria-label="{{ __('lynx-media::admin.zoom', ['file' => $file->name]) }}" title="{{ __('lynx-media::admin.zoom', ['file' => $file->name]) }}">
                        <x-lucide-zoom-in class="size-4" aria-hidden="true" />
                    </button>
                </div>
            </div>
            @if ($canFocus)
                <p class="grid text-xs"><span class="font-medium">{{ __('lynx-media::admin.focus') }}</span><span class="text-muted-foreground">{{ __('lynx-media::admin.focus_help') }}</span></p>
            @endif
        </div>
    @elseif ($file->isVideo())
        <video src="{{ $file->url }}" controls preload="metadata" class="bg-muted block max-h-80 w-full rounded-md" data-media-player="video" x-effect="if (! open) $el.pause()"></video>
    @elseif ($file->isAudio())
        <div class="bg-muted grid gap-3 rounded-md p-4">
            <span class="text-center text-lg font-medium">{{ $file->extension() }}</span>
            <audio src="{{ $file->url }}" controls preload="metadata" class="w-full" data-media-player="audio" x-effect="if (! open) $el.pause()"></audio>
        </div>
    @else
        <span class="bg-muted flex aspect-[4/3] items-center justify-center rounded-md text-lg font-medium">{{ $file->extension() }}</span>
    @endif
    <dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 gap-y-1 text-sm">
        <dt class="text-muted-foreground">{{ __('lynx-media::admin.library.type') }}</dt>
        <dd>{{ $file->mime }}</dd>
        <dt class="text-muted-foreground">{{ __('lynx-media::admin.library.size') }}</dt>
        <dd class="tabular-nums">{{ \LynxCms\Core\Support\LocalizedNumber::fileSize($file->bytes) }}</dd>
        @if ($file->width !== null)
            <dt class="text-muted-foreground">{{ __('lynx-media::admin.library.dimensions') }}</dt>
            <dd class="tabular-nums">{{ $file->width }} × {{ $file->height }}</dd>
        @endif
        <dt class="text-muted-foreground">{{ __('lynx-media::admin.library.uploaded') }}</dt>
        <dd><time datetime="{{ $file->uploadedAt->toIso8601String() }}">{{ $file->uploadedAt->locale(app()->getLocale())->isoFormat('LL') }}</time></dd>
    </dl>
    <label class="grid gap-1 text-sm">
        <span class="text-muted-foreground">{{ __('lynx-media::admin.library.address') }}</span>
        <input type="text" class="blat-input font-mono text-xs" value="{{ url($file->url) }}" readonly x-on:focus="$el.select()">
    </label>
</div>
