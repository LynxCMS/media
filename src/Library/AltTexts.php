<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use LynxCms\Core\Fields\FieldRegistry;
use LynxCms\Core\Fields\Items\ItemTable;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\MediaTables;
use stdClass;

/**
 * Whether the library's images have alt text, for the list view: "set" when any language has
 * some (the others fall back to it), "missing", "decorative", "none" for files that are not
 * images, or "unknown". A library file's alt text is on its row (ADR-0162); a page file's is in
 * the value of the page it was uploaded for.
 *
 * @internal
 */
final readonly class AltTexts
{
    public const string SET = 'set';

    public const string MISSING = 'missing';

    public const string DECORATIVE = 'decorative';

    public const string NONE = 'none';

    /** A page file whose details this list can't read, such as one inside a repeater item. */
    public const string UNKNOWN = 'unknown';

    /**
     * @param  list<stdClass>  $rows  library rows
     * @return array<int, string> status by row id
     */
    public function statuses(array $rows): array
    {
        $images = array_values(array_filter($rows, fn (stdClass $row): bool => str_starts_with(Value::string($row->mime ?? ''), 'image/')));
        $described = $this->libraryAlts($images) + $this->pageAlts($images);
        $statuses = [];

        foreach ($rows as $row) {
            $id = Value::int($row->id);
            $statuses[$id] = match (true) {
                ! in_array($row, $images, true) => self::NONE,
                $row->home_page_id === null && (bool) $row->is_decorative => self::DECORATIVE,
                default => $described[$id] ?? self::MISSING,
            };
        }

        return $statuses;
    }

    /**
     * @param  list<stdClass>  $images
     * @return array<int, string>
     */
    private function libraryAlts(array $images): array
    {
        $ids = array_map(fn (stdClass $row): int => Value::int($row->id), array_filter($images, fn (stdClass $row): bool => $row->home_page_id === null));
        $withAlt = $ids === [] ? [] : Value::ints(DB::table(MediaTables::TEXTS)->whereIn('media_id', $ids)->whereNotNull('alt')->where('alt', '!=', '')->distinct()->pluck('media_id')->all());

        return array_fill_keys($withAlt, self::SET);
    }

    /**
     * A page file's alt text and Decorative switch, from the images field of the page it was
     * uploaded for: the switch on the item row, alt text on the language rows (ADR-0044). A file
     * inside a repeater or matrix item is UNKNOWN.
     *
     * @param  list<stdClass>  $images
     * @return array<int, string>
     */
    private function pageAlts(array $images): array
    {
        $homes = [];

        foreach ($images as $row) {
            if ($row->home_page_id !== null) {
                $homes[Value::int($row->id)] = Value::int($row->home_page_id);
            }
        }

        $statuses = array_fill_keys(array_keys($homes), self::UNKNOWN);
        $usages = $homes === [] ? [] : DB::table(MediaTables::USAGES)->whereIn('media_id', array_keys($homes))->get(['media_id', 'page_id', 'field_id', 'item_key'])->all();

        foreach ($usages as $usage) {
            $mediaId = Value::int($usage->media_id);
            $field = app(FieldRegistry::class)->find(Value::int($usage->field_id));

            if ($statuses[$mediaId] === self::UNKNOWN && $homes[$mediaId] === Value::int($usage->page_id) && $field?->fieldType() instanceof ImagesType) {
                $statuses[$mediaId] = $this->itemStatus($field->table(), Value::int($usage->page_id), Value::string($usage->item_key));
            }
        }

        return $statuses;
    }

    private function itemStatus(string $table, int $pageId, string $item): string
    {
        $isDecorative = false;
        $hasAlt = false;

        foreach (DB::table($table)->where('page_id', $pageId)->where('item', $item)->get(['language_id', 'data']) as $row) {
            $data = Value::map(json_decode(Value::string($row->data, '{}'), true));
            $isDecorative = $isDecorative || (Value::int($row->language_id) === ItemTable::ITEM_ROW && (bool) ($data['decorative'] ?? false));
            $hasAlt = $hasAlt || trim(Value::string($data['alt'] ?? '')) !== '';
        }

        return $isDecorative ? self::DECORATIVE : ($hasAlt ? self::SET : self::MISSING);
    }
}
