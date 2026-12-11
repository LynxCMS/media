<?php

declare(strict_types=1);

namespace LynxCms\Media\View;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use LynxCms\Media\Values\Pagevideo;

/**
 * <x-lynx-video :video="$page->intro" />: a video tag with its poster, its source and a captions
 * track per language (ADR-0167). The current language's captions are on by default, or the next
 * along its fallback chain. A video that plays by itself is muted, as browsers require. Renders
 * nothing without a video.
 *
 * @internal
 */
final class VideoComponent extends Component
{
    public function __construct(
        public ?Pagevideo $video = null,
        public bool $autoplay = false,
        public bool $loop = false,
        public bool $muted = false,
        public bool $controls = true,
        public string $preload = 'metadata',
        public int $posterWidth = 1280,
    ) {}

    public function render(): View
    {
        $poster = $this->video?->poster();

        return view('lynx-media::components.video', [
            'posterUrl' => $poster?->resize($this->posterWidth)->url(),
            'tracks' => $this->video === null ? [] : $this->tracks($this->video),
        ]);
    }

    /**
     * @return list<array{src: string, srclang: string, label: string, default: bool}>
     */
    private function tracks(Pagevideo $video): array
    {
        $captions = $video->captions();
        $shown = null;

        foreach (lynx()->languages->chain() as $step) {
            if (isset($captions[(string) $step->code])) {
                $shown = (string) $step->code;
                break;
            }
        }

        $tracks = [];

        foreach ($captions as $code => $file) {
            $language = lynx()->languages->find($code);

            if ($language !== null) {
                $tracks[] = ['src' => $file->url(), 'srclang' => $language->appLocale(), 'label' => (string) $language->name, 'default' => $code === $shown];
            }
        }

        return $tracks;
    }
}
