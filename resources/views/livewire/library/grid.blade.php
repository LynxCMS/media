{{-- The files as tiles: a thumbnail or the extension, the name and the size. A tile opens the file's details; an image's zoom button shows it at full size. --}}
<ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6" aria-label="{{ __('lynx-media::admin.library.files') }}">
    @foreach ($files as $file)
        <li wire:key="file-{{ $file->id }}" class="bg-card relative overflow-hidden rounded-md border" data-media-file="{{ $file->id }}">
            <button type="button" class="focus-visible:ring-ring block w-full text-start focus-visible:ring-2 focus-visible:outline-none"
                    x-on:click="$dispatch('media-open', { id: {{ $file->id }} })" aria-label="{{ __('lynx-media::admin.library.open', ['file' => $file->name]) }}">
                @if ($file->thumbnail !== null)
                    <img src="{{ $file->thumbnail }}" alt="" class="bg-muted aspect-square w-full object-cover" loading="lazy">
                @else
                    <span class="bg-muted flex aspect-square items-center justify-center text-sm font-medium">{{ $file->extension() }}</span>
                @endif
                <span class="grid gap-0.5 p-2 text-xs">
                    <span class="truncate font-medium" title="{{ $file->name }}">{{ $file->name }}</span>
                    <span class="text-muted-foreground">{{ $file->width !== null ? $file->width.' × '.$file->height.' · ' : '' }}{{ \LynxCms\Core\Support\LocalizedNumber::fileSize($file->bytes) }}</span>
                </span>
            </button>
            @if ($file->isImage())
                <button type="button" data-media-zoom="{{ $file->id }}"
                        class="bg-background/85 text-foreground hover:bg-background focus-visible:ring-ring absolute top-1.5 right-1.5 grid size-7 place-items-center rounded-md shadow-sm focus-visible:ring-2 focus-visible:outline-none"
                        x-on:click="zoom = { url: {{ Js::from($file->url) }}, name: {{ Js::from($file->name) }} }; $dispatch('open-dialog-media-zoom')"
                        aria-label="{{ __('lynx-media::admin.zoom', ['file' => $file->name]) }}" title="{{ __('lynx-media::admin.zoom', ['file' => $file->name]) }}">
                    <x-lucide-zoom-in class="size-4" aria-hidden="true" />
                </button>
            @endif
        </li>
    @endforeach
</ul>
