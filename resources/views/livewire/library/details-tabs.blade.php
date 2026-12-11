{{-- The details dialog's tabs: the file's facts and details, then the pages that use it and Delete. --}}
@php($usedCount = count($usedIn['pages']) + $usedIn['hidden'])
<x-lynx-admin::ui.tabs value="details" class="gap-5">
    <x-lynx-admin::ui.tabs-list variant="underline">
        <x-lynx-admin::ui.tabs-trigger value="details" data-media-details-tab="details">{{ __('lynx-media::admin.library.details_tab') }}</x-lynx-admin::ui.tabs-trigger>
        <x-lynx-admin::ui.tabs-trigger value="used" data-media-details-tab="used">
            {{ __('lynx-media::admin.library.used_in') }}
            <x-lynx-admin::ui.badge variant="secondary" data-media-used-count="{{ $usedCount }}">{{ \LynxCms\Core\Support\LocalizedNumber::format($usedCount) }}</x-lynx-admin::ui.badge>
        </x-lynx-admin::ui.tabs-trigger>
    </x-lynx-admin::ui.tabs-list>
    <div role="tabpanel" :id="$id('blat-tabpanel', 'details')" :aria-labelledby="$id('blat-tab', 'details')" x-show="tab === 'details'" class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]" data-media-details-panel="details">
        @include('lynx-media::livewire.library.details-facts')
        @include('lynx-media::livewire.library.details-form')
    </div>
    <div role="tabpanel" :id="$id('blat-tabpanel', 'used')" :aria-labelledby="$id('blat-tab', 'used')" x-show="tab === 'used'" x-cloak class="grid gap-5" data-media-details-panel="used">
        @include('lynx-media::livewire.library.details-used-in')
        @if ($canDelete)
            @include('lynx-media::livewire.library.details-delete')
        @endif
    </div>
</x-lynx-admin::ui.tabs>
