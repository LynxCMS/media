{{--
    A video from another site (ADR-0168): its player in a 16:9 box, or a picture whose play button
    opens the player in a dialog. Closing the dialog removes the player, so the video stops.
    Styles use :where() so the site's own CSS overrides them.
--}}
@if ($embed && ! $isImage)
<div {{ $attributes->merge(['class' => 'lynx-embed']) }} style="aspect-ratio: 16 / 9">
    <iframe src="{{ $embed->player() }}" title="{{ $frameTitle }}" loading="lazy" style="width: 100%; height: 100%; border: 0"
            referrerpolicy="strict-origin-when-cross-origin" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen></iframe>
</div>
@elseif ($embed)
<div {{ $attributes->merge(['class' => 'lynx-embed']) }} data-lynx-embed>
    <button type="button" class="lynx-embed-open" data-lynx-embed-open aria-haspopup="dialog" aria-label="{{ $playLabel }}">
        @if ($picture)
            <x-lynx-image :image="$picture" :width="$width" :height="$height" :sizes="$sizes" :lazy="$lazy" :alt="$alt ?? ''" />
        @else
            <span class="lynx-embed-blank"></span>
        @endif
        <svg class="lynx-embed-icon" viewBox="0 0 64 64" aria-hidden="true" focusable="false"><circle cx="32" cy="32" r="32" fill="rgb(0 0 0 / .7)"/><path d="M26 20v24l19-12z" fill="#fff"/></svg>
    </button>
    <dialog class="lynx-embed-dialog" data-lynx-embed-dialog data-player="{{ $embed->player(autoplay: true) }}" data-title="{{ $frameTitle }}" aria-label="{{ $frameTitle }}">
        <form method="dialog">
            <button class="lynx-embed-close" aria-label="{{ __('lynx-media::embed.close') }}">
                <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
        </form>
        <div class="lynx-embed-frame" data-lynx-embed-frame></div>
    </dialog>
</div>
@once
<style @if ($nonce) nonce="{{ $nonce }}" @endif>
:where(.lynx-embed-open) { position: relative; display: block; width: 100%; padding: 0; border: 0; background: #111; cursor: pointer; }
:where(.lynx-embed-open img) { display: block; width: 100%; height: auto; }
:where(.lynx-embed-blank) { display: block; aspect-ratio: 16 / 9; }
:where(.lynx-embed-icon) { position: absolute; inset: 0; width: 4rem; height: 4rem; margin: auto; }
:where(.lynx-embed-dialog) { width: min(92vw, 70rem); padding: 0; border: 0; background: #000; overflow: visible; }
:where(.lynx-embed-dialog)::backdrop { background: rgb(0 0 0 / .85); }
:where(.lynx-embed-frame) { aspect-ratio: 16 / 9; }
:where(.lynx-embed-frame iframe) { display: block; width: 100%; height: 100%; border: 0; }
:where(.lynx-embed-close) { position: absolute; top: -2.75rem; right: 0; padding: .5rem; border: 0; background: none; color: #fff; cursor: pointer; }
</style>
<script @if ($nonce) nonce="{{ $nonce }}" @endif>
document.addEventListener('click', (event) => {
    const dialog = event.target.closest('[data-lynx-embed]')?.querySelector('[data-lynx-embed-dialog]');
    if (event.target.matches('[data-lynx-embed-dialog]')) {
        event.target.close();
    } else if (dialog && event.target.closest('[data-lynx-embed-open]')) {
        const frame = document.createElement('iframe');
        frame.src = dialog.dataset.player;
        frame.title = dialog.dataset.title;
        frame.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
        frame.allowFullscreen = true;
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        dialog.querySelector('[data-lynx-embed-frame]').replaceChildren(frame);
        dialog.showModal();
    }
});
document.addEventListener('close', (event) => {
    if (event.target.matches?.('[data-lynx-embed-dialog]')) {
        event.target.querySelector('[data-lynx-embed-frame]').replaceChildren();
    }
}, true);
</script>
@endonce
@endif
