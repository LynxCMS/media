<?php

declare(strict_types=1);

namespace LynxCms\Media\View;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use LynxCms\Media\Values\Pageimage;
use Stringable;

/**
 * <x-lynx-image :image="$page->hero" :width="1200" :height="675" sizes="100vw" />: an img tag with
 * a cropped (both sizes) or resized size, a srcset of smaller widths, the description as alt text
 * and lazy loading (ADR-0046); with figure, a <figure> whose caption holds the file's caption and
 * copyright fields (ADR-0160). Renders nothing without an image.
 *
 * @internal
 */
final class ImageComponent extends Component
{
    /** Fractions of the width offered in the srcset. */
    private const array SRCSET_STEPS = [0.5, 0.75, 1];

    public function __construct(
        public ?Pageimage $image = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $alt = null,
        public ?string $sizes = null,
        public bool $lazy = true,
        public bool $figure = false,
    ) {}

    public function render(): View
    {
        $image = $this->image;
        $shown = $image === null ? null : ($this->width !== null && $this->height !== null ? $image->size($this->width, $this->height) : $image->resize($this->width, $this->height));
        $srcset = [];

        if ($image !== null && $shown !== null && ($this->width === null || $this->height === null)) {
            $srcset = array_values(array_unique(array_map(fn (float $step): int => max(1, (int) round($shown->width() * $step)), self::SRCSET_STEPS)));
        }

        $isCrop = $image !== null && $this->width !== null && $this->height !== null;

        return view('lynx-media::components.image', [
            'shown' => $shown,
            // A crop fills its box at the focus point, so an image shown while its size is made
            // in a queue (lynx-media.queue_sizes) is cropped by the browser at the same place.
            'cropStyle' => $isCrop ? 'object-fit: cover; object-position: '.$image->focus()['x'].'% '.$image->focus()['y'].'%' : null,
            'srcset' => $image !== null && $srcset !== [] ? $image->srcset($srcset) : null,
            'altText' => $this->alt ?? $image?->alt() ?? '',
            // In a <figure>, the file's caption and copyright fields (ADR-0160), when its media field has them.
            'caption' => $this->figure && $image !== null ? $this->text($image, 'caption') : null,
            'credit' => $this->figure && $image !== null ? $this->text($image, 'copyright') : null,
        ]);
    }

    private function text(Pageimage $image, string $field): string
    {
        $value = $image->get($field);

        return $value instanceof Stringable || is_scalar($value) ? trim((string) $value) : '';
    }
}
