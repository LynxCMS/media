{{-- Numbered pages of the list, with gaps ($pages: page numbers, null for a gap). --}}
<nav aria-label="{{ __('lynx-media::admin.library.pages') }}" class="flex flex-wrap items-center gap-1">
    <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="goToPage({{ $page - 1 }})" :disabled="$page <= 1">{{ __('lynx-media::admin.library.previous') }}</x-lynx-admin::ui.button>
    @foreach ($pages as $link)
        @if ($link === null)
            <span class="text-muted-foreground px-1" aria-hidden="true">…</span>
        @else
            <x-lynx-admin::ui.button :variant="$link === $page ? 'default' : 'outline'" size="xs" type="button" wire:click="goToPage({{ $link }})" class="tabular-nums"
                aria-current="{{ $link === $page ? 'page' : 'false' }}">{{ $link }}</x-lynx-admin::ui.button>
        @endif
    @endforeach
    <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="goToPage({{ $page + 1 }})" :disabled="$page >= $lastPage">{{ __('lynx-media::admin.library.next') }}</x-lynx-admin::ui.button>
    <span class="text-muted-foreground ms-2 text-sm">{{ trans_choice('lynx-media::admin.library.count', $total, ['count' => \LynxCms\Core\Support\LocalizedNumber::format($total)]) }}</span>
</nav>
