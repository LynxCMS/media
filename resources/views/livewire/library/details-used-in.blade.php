{{-- Pages that use the file and the user may view, linked to the field; others counted without names. --}}
<section class="grid gap-2 border-t pt-4" aria-labelledby="media-used-in">
    <h3 id="media-used-in" class="text-sm font-medium">{{ __('lynx-media::admin.library.used_in') }}</h3>
    @if ($usedIn['pages'] === [] && $usedIn['hidden'] === 0)
        <p class="text-muted-foreground text-sm">{{ __('lynx-media::admin.library.not_used') }}</p>
    @else
        <ul class="grid gap-1 text-sm">
            @foreach ($usedIn['pages'] as $page)
                <li data-media-used-on="{{ $page['id'] }}"><a href="{{ $page['url'] }}" class="text-primary underline-offset-4 hover:underline">{{ $page['title'] }}</a></li>
            @endforeach
        </ul>
        @if ($usedIn['hidden'] > 0)
            <p class="text-muted-foreground text-sm" data-media-used-hidden="{{ $usedIn['hidden'] }}">{{ trans_choice('lynx-media::admin.library.used_hidden', $usedIn['hidden'], ['count' => $usedIn['hidden']]) }}</p>
        @endif
    @endif
</section>
