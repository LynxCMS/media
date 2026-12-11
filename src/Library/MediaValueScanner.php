<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use LynxCms\Core\Fields\FieldRegistry;
use LynxCms\Core\Fields\Items\ItemFieldType;
use LynxCms\Core\Fields\Items\ItemTable;
use LynxCms\Core\Languages\LanguageRegistry;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\Fields\VideosType;

/**
 * Reads the media items pages' values hold (ADR-0165): in media fields, and inside repeater and
 * matrix items, from every field table, so orphaned values count too (rule 6). Reads only.
 *
 * @internal
 */
final readonly class MediaValueScanner
{
    public function __construct(private FieldRegistry $fields, private LanguageRegistry $languages) {}

    /**
     * @param  list<int>  $pageIds
     * @return list<MediaUse>
     */
    public function scan(array $pageIds): array
    {
        if ($pageIds === []) {
            return [];
        }

        $privateNames = $this->privateFieldNames();
        $uses = [];

        foreach ($this->fields->all() as $field) {
            if (! $field->fieldType() instanceof ItemFieldType) {
                continue;
            }

            $isMedia = $field->fieldType() instanceof MediaFieldType;
            $rows = DB::table($field->table())->whereIn('page_id', $pageIds)->where('language_id', ItemTable::ITEM_ROW)->get(['page_id', 'item', 'data']);

            foreach ($rows as $row) {
                $data = json_decode(Value::string($row->data), true);
                $context = new ScanContext(Value::int($row->page_id), $field, $privateNames);
                // A media field's row is one item; a repeater's or matrix's holds media items inside.
                $isMedia
                    ? $this->item(Value::map($data), Value::string($row->item), isset($privateNames[$field->name]), $context, $uses)
                    : $this->walk($data, false, $context, $uses);
            }
        }

        return $uses;
    }

    /**
     * Every page that holds a value in an item field: what a full sync goes through.
     *
     * @return list<int>
     */
    public function pagesWithItems(): array
    {
        $ids = [];

        foreach ($this->fields->all() as $field) {
            if ($field->fieldType() instanceof ItemFieldType) {
                array_push($ids, ...Value::ints(DB::table($field->table())->distinct()->pluck('page_id')->all()));
            }
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }

    /** @param  list<MediaUse>  $uses */
    private function walk(mixed $node, bool $isPrivate, ScanContext $context, array &$uses): void
    {
        if (! is_array($node)) {
            return;
        }

        foreach ($node as $name => $child) {
            $childPrivate = $isPrivate || (is_string($name) && isset($context->privateNames[$name]));

            if (is_array($child) && is_string($child['key'] ?? null) && is_array($child['values'] ?? null) && is_string($child['values']['file'] ?? null)) {
                $this->item(Value::map($child['values']), $child['key'], $childPrivate, $context, $uses);
            } else {
                $this->walk($child, $childPrivate, $context, $uses);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<MediaUse>  $uses
     */
    private function item(array $values, string $key, bool $isPrivate, ScanContext $context, array &$uses): void
    {
        $file = Value::string($values['file'] ?? '');

        if ($file === '' || ! array_key_exists('bytes', $values)) {
            return;
        }

        $language = Value::string($values['language'] ?? '');
        $languageId = $language === '' ? null : $this->languages->find($language)?->id;
        $facts = array_intersect_key($values, array_flip(['name', 'bytes', 'mime', 'width', 'height']));
        $uses[] = new MediaUse($context->pageId, $file, (int) $context->field->id, $key, $languageId, $isPrivate, $facts);
        $poster = Value::string($values['poster'] ?? '');

        // A video's library poster is a use of that image (ADR-0167). A frame poster belongs to its
        // video alone, as captions do: pruning and serving read it from the page's value.
        if ($poster !== '' && ! VideosType::isFrame($poster)) {
            $uses[] = new MediaUse($context->pageId, $poster, (int) $context->field->id, $key, $languageId, false, []);
        }
    }

    /**
     * Names of media fields that keep their files private (ADR-0077): their files get no row.
     *
     * @return array<string, true>
     */
    private function privateFieldNames(): array
    {
        $names = [];

        foreach ($this->fields->all() as $field) {
            if ($field->fieldType() instanceof MediaFieldType && MediaFieldType::isPrivate($field->config())) {
                $names[$field->name] = true;
            }
        }

        return $names;
    }
}
