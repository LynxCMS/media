<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use LynxCms\Core\Models\Field;

/**
 * The row MediaValueScanner is reading: its page, the field whose table holds it, and the names
 * of private media fields.
 *
 * @internal
 */
final readonly class ScanContext
{
    /** @param  array<string, true>  $privateNames */
    public function __construct(public int $pageId, public Field $field, public array $privateNames) {}
}
