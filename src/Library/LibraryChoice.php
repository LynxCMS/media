<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use LynxCms\Contracts\Actions\Actor;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\Fields\MediaFieldType;

/**
 * The files chosen in Choose from library, as a media field's values (ADR-0163): those the actor
 * may see and the field takes (its extensions, and dimensions for an images field), with the facts
 * their rows hold. pages.save checks them again when the page is saved.
 *
 * @internal
 */
final readonly class LibraryChoice
{
    public function __construct(private LibraryRows $rows, private MediaAccess $access) {}

    /**
     * @param  list<int>  $ids
     * @param  array<string, mixed>  $settings  the field's
     * @return list<array<string, mixed>> file, bytes, mime, and width and height for images
     */
    public function entries(Actor $actor, array $ids, MediaFieldType $type, array $settings): array
    {
        if (MediaFieldType::isPrivate($settings)) {
            return [];
        }

        $entries = [];

        foreach (array_unique($ids) as $id) {
            $row = $this->rows->find($id);

            if ($row !== null && $this->access->canSee($actor, $row) && $this->takes($row, $type, $settings)) {
                $entries[] = array_filter([
                    'file' => Value::string($row->path),
                    'name' => Value::string($row->name),
                    'bytes' => Value::int($row->bytes),
                    'mime' => Value::string($row->mime),
                    'width' => $type instanceof ImagesType ? Value::int($row->width) : null,
                    'height' => $type instanceof ImagesType ? Value::int($row->height) : null,
                ], fn (mixed $value): bool => $value !== null);
            }
        }

        return $entries;
    }

    /** @param  array<string, mixed>  $settings */
    private function takes(object $row, MediaFieldType $type, array $settings): bool
    {
        $extension = strtolower(pathinfo(Value::string($row->path ?? ''), PATHINFO_EXTENSION));

        return in_array($extension, $type->extensions($settings), true)
            && (! $type instanceof ImagesType || Value::int($row->width ?? 0) > 0);
    }
}
