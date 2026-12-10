<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Database\Query\Builder;
use LynxCms\Core\Fields\FieldRegistry;
use LynxCms\Core\Fields\Items\ItemTable;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\MediaTables;

/**
 * The library's Missing alt text filter, in SQL so the list pages: images that are not decorative
 * and have alt text in no language, by the rules AltTexts shows. A library file's alt text is on
 * its texts; a page file's on the language rows of the images field it was uploaded to. A file
 * inside a repeater or matrix item is left out, as the list can't tell.
 *
 * @internal
 */
final readonly class MissingAltTexts
{
    public function apply(Builder $query): void
    {
        $media = MediaTables::MEDIA;
        $query->whereLike('mime', 'image/%')->where(function (Builder $missing) use ($media): void {
            $missing->where(fn (Builder $library) => $library->whereNull('home_page_id')->where('is_decorative', false)
                ->whereNotExists(fn (Builder $texts) => $texts->selectRaw('1')->from(MediaTables::TEXTS)
                    ->whereColumn(MediaTables::TEXTS.'.media_id', $media.'.id')
                    ->whereNotNull('alt')->where('alt', '!=', '')));

            foreach ($this->imageTables() as $fieldId => $table) {
                $missing->orWhereExists(fn (Builder $usage) => $usage->selectRaw('1')->from(MediaTables::USAGES)
                    ->whereColumn(MediaTables::USAGES.'.media_id', $media.'.id')
                    ->whereColumn(MediaTables::USAGES.'.page_id', $media.'.home_page_id')
                    ->where(MediaTables::USAGES.'.field_id', $fieldId)
                    ->whereNotExists(fn (Builder $described) => $described->selectRaw('1')->from($table)
                        ->whereColumn($table.'.page_id', MediaTables::USAGES.'.page_id')
                        ->whereColumn($table.'.item', MediaTables::USAGES.'.item_key')
                        ->where(fn (Builder $either) => $either
                            ->where(fn (Builder $decorative) => $decorative->where($table.'.language_id', ItemTable::ITEM_ROW)->where($table.'.data->decorative', true))
                            ->orWhere(fn (Builder $alt) => $alt->whereNotNull($table.'.data->alt')->where($table.'.data->alt', '!=', '')))));
            }
        });
    }

    /**
     * The tables of the site's images fields, by field id.
     *
     * @return array<int, string>
     */
    private function imageTables(): array
    {
        $tables = [];

        foreach (app(FieldRegistry::class)->all() as $field) {
            if ($field->fieldType() instanceof ImagesType) {
                $tables[(int) $field->id] = $field->table();
            }
        }

        return $tables;
    }
}
