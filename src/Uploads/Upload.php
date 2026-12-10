<?php

declare(strict_types=1);

namespace LynxCms\Media\Uploads;

/**
 * A checked upload: the bytes to store, the name it came with, the extension to store it under,
 * and the entry's facts (bytes, mime, and for images width, height and focus).
 *
 * @internal
 */
final readonly class Upload
{
    /** @param  array<string, mixed>  $values */
    public function __construct(public string $contents, public string $name, public string $extension, public array $values) {}
}
