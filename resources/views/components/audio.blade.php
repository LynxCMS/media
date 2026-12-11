@if ($audio)
<audio {{ $attributes }} preload="{{ $preload }}" @if ($controls) controls @endif>
    <source src="{{ $audio->url() }}" type="{{ $audio->mime() }}">
</audio>
@if ($paragraphs !== [])
<details class="lynx-audio-transcript">
    <summary>{{ __('lynx-media::audio.transcript') }}</summary>
    @foreach ($paragraphs as $paragraph)
        <p>{!! nl2br(e($paragraph), false) !!}</p>
    @endforeach
</details>
@endif
@endif
