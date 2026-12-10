{{-- The files as rows: name, type, alt text, size, dimensions and upload date. A row's name opens its details; an image's thumbnail shows it at full size. --}}
<x-lynx-admin::ui.table variant="card">
    <x-lynx-admin::ui.table-header>
        <x-lynx-admin::ui.table-row class="hover:bg-transparent">
            <x-lynx-admin::ui.table-head class="w-14"><span class="sr-only">{{ __('lynx-media::admin.library.preview') }}</span></x-lynx-admin::ui.table-head>
            <x-lynx-admin::ui.table-head>{{ __('lynx-media::admin.library.name') }}</x-lynx-admin::ui.table-head>
            <x-lynx-admin::ui.table-head>{{ __('lynx-media::admin.library.type') }}</x-lynx-admin::ui.table-head>
            <x-lynx-admin::ui.table-head>{{ __('lynx-media::admin.alt') }}</x-lynx-admin::ui.table-head>
            <x-lynx-admin::ui.table-head class="text-end">{{ __('lynx-media::admin.library.size') }}</x-lynx-admin::ui.table-head>
            <x-lynx-admin::ui.table-head>{{ __('lynx-media::admin.library.uploaded') }}</x-lynx-admin::ui.table-head>
        </x-lynx-admin::ui.table-row>
    </x-lynx-admin::ui.table-header>
    <x-lynx-admin::ui.table-body>
        @foreach ($files as $file)
            <x-lynx-admin::ui.table-row wire:key="file-{{ $file->id }}" data-media-file="{{ $file->id }}">
                <x-lynx-admin::ui.table-cell>
                    @if ($file->thumbnail !== null)
                        <button type="button" data-media-zoom="{{ $file->id }}" class="focus-visible:ring-ring block cursor-zoom-in rounded focus-visible:ring-2 focus-visible:outline-none"
                                x-on:click="zoom = { url: {{ Js::from($file->url) }}, name: {{ Js::from($file->name) }} }; $dispatch('open-dialog-media-zoom')"
                                aria-label="{{ __('lynx-media::admin.zoom', ['file' => $file->name]) }}" title="{{ __('lynx-media::admin.zoom', ['file' => $file->name]) }}">
                            <img src="{{ $file->thumbnail }}" alt="" class="bg-muted size-10 rounded object-cover" loading="lazy">
                        </button>
                    @else
                        <span class="bg-muted flex size-10 items-center justify-center rounded text-[0.65rem] font-medium">{{ $file->extension() }}</span>
                    @endif
                </x-lynx-admin::ui.table-cell>
                <x-lynx-admin::ui.table-cell class="max-w-72">
                    <button type="button" class="text-primary block truncate underline-offset-4 hover:underline" x-on:click="$dispatch('media-open', { id: {{ $file->id }} })">{{ $file->name }}</button>
                </x-lynx-admin::ui.table-cell>
                <x-lynx-admin::ui.table-cell class="text-muted-foreground">{{ $file->mime }}</x-lynx-admin::ui.table-cell>
                @php($alt = $altTexts[$file->id] ?? \LynxCms\Media\Library\AltTexts::NONE)
                <x-lynx-admin::ui.table-cell data-media-alt="{{ $file->id }}:{{ $alt }}">
                    @if ($alt === \LynxCms\Media\Library\AltTexts::NONE)
                        <span class="text-muted-foreground" aria-label="{{ __('lynx-media::admin.library.alt_none') }}">—</span>
                    @elseif ($alt === \LynxCms\Media\Library\AltTexts::UNKNOWN)
                        <span class="text-muted-foreground text-xs">{{ __('lynx-media::admin.library.alt_unknown') }}</span>
                    @else
                        <x-lynx-admin::ui.badge :variant="$alt === \LynxCms\Media\Library\AltTexts::MISSING ? 'destructive' : ($alt === \LynxCms\Media\Library\AltTexts::SET ? 'secondary' : 'outline')">{{ __('lynx-media::admin.library.alt_'.$alt) }}</x-lynx-admin::ui.badge>
                    @endif
                </x-lynx-admin::ui.table-cell>
                <x-lynx-admin::ui.table-cell class="text-muted-foreground text-end tabular-nums">{{ \LynxCms\Core\Support\LocalizedNumber::fileSize($file->bytes) }}{{ $file->width !== null ? ' · '.$file->width.' × '.$file->height : '' }}</x-lynx-admin::ui.table-cell>
                <x-lynx-admin::ui.table-cell class="text-muted-foreground"><time datetime="{{ $file->uploadedAt->toIso8601String() }}">{{ $file->uploadedAt->locale(app()->getLocale())->isoFormat('ll') }}</time></x-lynx-admin::ui.table-cell>
            </x-lynx-admin::ui.table-row>
        @endforeach
    </x-lynx-admin::ui.table-body>
</x-lynx-admin::ui.table>
