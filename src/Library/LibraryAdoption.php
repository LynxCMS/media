<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use LynxCms\Core\Fields\FieldRegistry;
use LynxCms\Core\Fields\Items\ItemTable;
use LynxCms\Core\Support\Value;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\Fields\MediaFieldType;
use LynxCms\Media\MediaTables;

/**
 * Makes a page file a library file once another page uses it (ADR-0162): its details are copied
 * from the uploading page's value to its row, and home_page_id becomes null, so only library files
 * are shared. A draft counts as its page. The file stays where it is stored, and the uploading
 * page keeps its own details. A file inside a repeater or matrix item becomes a library file
 * without them, as they aren't in its field's table.
 *
 * @internal
 */
final readonly class LibraryAdoption
{
    public function __construct(private MediaAccess $access) {}

    /**
     * Adopts the page files that these pages use and belong to other pages.
     *
     * @param  list<int>  $pageIds
     */
    public function adopt(array $pageIds): void
    {
        $uses = DB::table(MediaTables::USAGES)
            ->join(MediaTables::MEDIA, MediaTables::MEDIA.'.id', '=', MediaTables::USAGES.'.media_id')
            ->whereIn(MediaTables::USAGES.'.page_id', $pageIds)
            ->whereNotNull(MediaTables::MEDIA.'.home_page_id')
            ->distinct()
            ->get([MediaTables::MEDIA.'.id', MediaTables::MEDIA.'.home_page_id', MediaTables::USAGES.'.page_id'])
            ->all();

        $owners = $uses === [] ? [] : $this->access->owners(array_values(array_unique(array_map(fn (object $use): int => Value::int($use->page_id), $uses))));
        $adopted = [];

        foreach ($uses as $use) {
            $id = Value::int($use->id);
            $home = Value::int($use->home_page_id);

            if (! isset($adopted[$id]) && ($owners[Value::int($use->page_id)] ?? Value::int($use->page_id)) !== $home) {
                $this->adoptOne($id, $home);
                $adopted[$id] = true;
            }
        }
    }

    private function adoptOne(int $mediaId, int $home): void
    {
        $details = $this->details($mediaId, $home);
        DB::table(MediaTables::MEDIA)->where('id', $mediaId)->update(['home_page_id' => null, 'updated_at' => now()] + $details['row']);
        DB::table(MediaTables::TEXTS)->where('media_id', $mediaId)->delete();

        foreach ($details['texts'] as $languageId => $text) {
            DB::table(MediaTables::TEXTS)->insert(['media_id' => $mediaId, 'language_id' => $languageId] + $text);
        }

        app(LibraryFallback::class)->forget();
    }

    /**
     * The file's details in its uploading page's value: tags, focus and decorative for its row,
     * alt text and description per language.
     *
     * @return array{row: array<string, mixed>, texts: array<int, array{alt: ?string, description: ?string}>}
     */
    private function details(int $mediaId, int $home): array
    {
        $usage = DB::table(MediaTables::USAGES)->where('media_id', $mediaId)->where('page_id', $home)->first(['field_id', 'item_key']);
        $field = $usage === null ? null : app(FieldRegistry::class)->find(Value::int($usage->field_id));
        $details = ['row' => [], 'texts' => []];

        if ($usage === null || $field === null || ! $field->fieldType() instanceof MediaFieldType) {
            return $details;
        }

        foreach (DB::table($field->table())->where('page_id', $home)->where('item', Value::string($usage->item_key))->get(['language_id', 'data']) as $row) {
            $data = Value::map(json_decode(Value::string($row->data, '{}'), true));
            $languageId = Value::int($row->language_id);

            if ($languageId === ItemTable::ITEM_ROW) {
                $details['row'] = $this->rowDetails($data, $field->fieldType() instanceof ImagesType);
            } elseif (($text = $this->text($data)) !== null) {
                $details['texts'][$languageId] = $text;
            }
        }

        return $details;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function rowDetails(array $data, bool $isImage): array
    {
        $tags = Value::strings($data['tags'] ?? []);
        $row = ['tags' => $tags === [] ? null : json_encode($tags), 'is_decorative' => (bool) ($data['decorative'] ?? false)];

        return $isImage && is_array($data['focus'] ?? null) ? $row + ['focus' => json_encode($data['focus'])] : $row;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{alt: ?string, description: ?string}|null
     */
    private function text(array $data): ?array
    {
        $alt = trim(Value::string($data['alt'] ?? ''));
        $description = trim(Value::string($data['description'] ?? ''));

        return $alt === '' && $description === '' ? null : ['alt' => $alt === '' ? null : $alt, 'description' => $description === '' ? null : $description];
    }
}
