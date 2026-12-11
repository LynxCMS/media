{{-- Pages that use the file and the user may view, linked to the field in a new tab; others counted without names. --}}
<section class="grid gap-2" aria-label="{{ __('lynx-media::admin.library.used_in') }}">
    @if ($usedIn['pages'] === [] && $usedIn['hidden'] === 0)
        <p class="text-muted-foreground text-sm">{{ __('lynx-media::admin.library.not_used') }}</p>
    @else
        <ul class="grid list-disc gap-1 ps-5 text-sm">
            @foreach ($usedIn['pages'] as $page)
                <li data-media-used-on="{{ $page['id'] }}">
                    <a href="{{ $page['url'] }}" target="_blank" rel="noopener" class="text-primary inline-flex items-center gap-1 underline-offset-4 hover:underline">
                        {{ $page['title'] }}
                        <x-lucide-external-link class="size-3.5 shrink-0" aria-hidden="true" />
                        <span class="sr-only">{{ __('lynx-media::admin.library.new_tab') }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($usedIn['hidden'] > 0)
            <p class="text-muted-foreground text-sm" data-media-used-hidden="{{ $usedIn['hidden'] }}">{{ trans_choice('lynx-media::admin.library.used_hidden', $usedIn['hidden'], ['count' => $usedIn['hidden']]) }}</p>
        @endif
    @endif
</section>
