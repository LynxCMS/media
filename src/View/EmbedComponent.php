<?php

declare(strict_types=1);

namespace LynxCms\Media\View;

use Illuminate\Support\Facades\Vite;
use Illuminate\View\Component;
use Illuminate\View\View;
use LynxCms\Media\Embeds\EmbedThumbnails;
use LynxCms\Media\Embeds\VideoEmbed;
use LynxCms\Media\Values\Pageimage;

/**
 * <x-lynx-embed>: a video on YouTube, Vimeo, Dailymotion or Loom (ADR-0168). Prints the site's
 * player, loaded lazily; with as-image or an image, a picture with a play button that plays the
 * video in a dialog, printed by <x-lynx-image> with its settings. The picture is the template's
 * image, else the video's thumbnail from its site. Prints nothing for any other address.
 *
 * @internal
 */
final class EmbedComponent extends Component
{
    public function __construct(
        public ?string $url = null,
        public ?Pageimage $image = null,
        public bool $asImage = false,
        public ?string $title = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $alt = null,
        public ?string $sizes = null,
        public bool $lazy = true,
    ) {}

    public function render(): View
    {
        $embed = VideoEmbed::parse($this->url);
        $isImage = $embed !== null && ($this->asImage || $this->image instanceof Pageimage);

        return view('lynx-media::components.embed', [
            'embed' => $embed,
            'isImage' => $isImage,
            'picture' => $isImage ? ($this->image ?? app(EmbedThumbnails::class)->image($embed)) : null,
            'frameTitle' => $this->title ?? __('lynx-media::embed.player'),
            'playLabel' => $this->title === null ? __('lynx-media::embed.play') : __('lynx-media::embed.play_titled', ['title' => $this->title]),
            'nonce' => Vite::cspNonce(),
        ]);
    }
}
