<?php

declare(strict_types=1);

namespace LynxCms\Media\Values;

use LynxCms\Core\Support\LocalizedText;

/**
 * An audio file of a page as templates read it (ADR-0167): a file with a transcript per language.
 * <x-lynx-audio> shows it.
 *
 * @api
 */
class Pageaudio extends Pagefile
{
    /** The transcript in the current language, or the next along its fallback chain; "" without one. */
    public function transcript(): string
    {
        return LocalizedText::from($this->values['transcript'] ?? [])->in();
    }

    public function hasTranscript(): bool
    {
        return $this->transcript() !== '';
    }
}
