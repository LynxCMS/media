<?php

declare(strict_types=1);

namespace LynxCms\Media\View;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use LynxCms\Media\Values\Pageaudio;

/**
 * <x-lynx-audio :audio="$page->episode" />: an audio tag with its source, and its transcript in the
 * current language in a <details> below it (ADR-0167). A blank line in the transcript starts a
 * paragraph. Renders nothing without audio.
 *
 * @internal
 */
final class AudioComponent extends Component
{
    public function __construct(
        public ?Pageaudio $audio = null,
        public bool $controls = true,
        public string $preload = 'metadata',
        public bool $transcript = true,
    ) {}

    public function render(): View
    {
        $text = $this->transcript ? ($this->audio?->transcript() ?? '') : '';

        return view('lynx-media::components.audio', [
            'paragraphs' => $text === '' ? [] : array_values(array_filter(array_map(trim(...), preg_split('/\R\s*\R/u', $text) ?: []))),
        ]);
    }
}
