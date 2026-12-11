@if ($video)
<video {{ $attributes }} preload="{{ $preload }}" playsinline @if ($controls) controls @endif @if ($autoplay) autoplay muted @elseif ($muted) muted @endif @if ($loop) loop @endif @if ($posterUrl) poster="{{ $posterUrl }}" @endif>
    {{-- Without a poster, #t=0.1 makes browsers show the first frame instead of a blank box. --}}
    <source src="{{ $video->url() }}{{ $posterUrl ? '' : '#t=0.1' }}" type="{{ $video->mime() }}">
@foreach ($tracks as $track)
    <track kind="captions" src="{{ $track['src'] }}" srclang="{{ $track['srclang'] }}" label="{{ $track['label'] }}" @if ($track['default']) default @endif>
@endforeach
</video>
@endif
