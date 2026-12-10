@if ($shown)
@if ($caption !== null || $credit !== null)<figure>@endif
<img src="{{ $shown->url() }}" width="{{ $shown->width() }}" height="{{ $shown->height() }}" alt="{{ $altText }}"
    @if ($srcset) srcset="{{ $srcset }}" @endif
    @if ($sizes) sizes="{{ $sizes }}" @endif
    @if ($lazy) loading="lazy" decoding="async" @endif
    {{ $cropStyle !== null ? $attributes->merge(['style' => $cropStyle]) : $attributes }}>
@if ($caption !== null || $credit !== null)
@if ($caption !== '' || $credit !== '')<figcaption>@if ($caption !== ''){{ $caption }}@endif @if ($credit !== '')<small>{{ $credit }}</small>@endif</figcaption>@endif
</figure>
@endif
@endif
