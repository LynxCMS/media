<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LynxCms\Core\Support\Value;
use LynxCms\Media\MediaTables;

/**
 * The media library's folders (ADR-0161): checks and writes for media.folders.save and
 * media.folders.delete. Folders nest; names are unique among a folder's own folders, ignoring case.
 *
 * @internal
 */
final readonly class LibraryFolders
{
    /** The most folders a chain is followed through, as a guard against a cycle stored by hand. */
    private const int MAX_DEPTH = 100;

    public function exists(int $id): bool
    {
        return DB::table(MediaTables::FOLDERS)->where('id', $id)->exists();
    }

    /** Adds a folder, or renames and moves one; returns its id. */
    public function save(?int $id, string $name, ?int $parent): int
    {
        $this->assertPlacement($id, $name, $parent);
        $now = now();

        if ($id === null) {
            return (int) DB::table(MediaTables::FOLDERS)->insertGetId(['name' => $name, 'parent_id' => $parent, 'created_at' => $now, 'updated_at' => $now]);
        }

        DB::table(MediaTables::FOLDERS)->where('id', $id)->update(['name' => $name, 'parent_id' => $parent, 'updated_at' => $now]);

        return $id;
    }

    /** Deletes an empty folder. */
    public function delete(int $id): void
    {
        $isEmpty = ! DB::table(MediaTables::FOLDERS)->where('parent_id', $id)->exists()
            && ! DB::table(MediaTables::MEDIA)->where('folder_id', $id)->exists();

        if (! $isEmpty) {
            throw ValidationException::withMessages(['id' => Value::string(__('lynx-media::validation.library.folder_not_empty'))]);
        }

        DB::table(MediaTables::FOLDERS)->where('id', $id)->delete();
    }

    private function assertPlacement(?int $id, string $name, ?int $parent): void
    {
        if ($parent !== null && ! $this->exists($parent)) {
            throw ValidationException::withMessages(['parent' => Value::string(__('lynx-media::validation.library.folder'))]);
        }

        if ($id !== null && $parent !== null && in_array($id, $this->chain($parent), true)) {
            throw ValidationException::withMessages(['parent' => Value::string(__('lynx-media::validation.library.folder_cycle'))]);
        }

        $siblings = DB::table(MediaTables::FOLDERS)->where('parent_id', $parent)->when($id !== null, fn ($query) => $query->where('id', '!=', $id))->pluck('name');

        foreach ($siblings as $sibling) {
            if (mb_strtolower(Value::string($sibling)) === mb_strtolower($name)) {
                throw ValidationException::withMessages(['name' => Value::string(__('lynx-media::validation.library.folder_name', ['name' => $name]))]);
            }
        }
    }

    /**
     * The folders from the top down to this one, for breadcrumbs.
     *
     * @return list<array{id: int, name: string}>
     */
    public function trail(int $folder): array
    {
        $chain = $this->chain($folder);
        $names = DB::table(MediaTables::FOLDERS)->whereIn('id', $chain)->pluck('name', 'id')->all();
        $trail = [];

        foreach (array_reverse($chain) as $id) {
            if (isset($names[$id])) {
                $trail[] = ['id' => $id, 'name' => Value::string($names[$id])];
            }
        }

        return $trail;
    }

    /**
     * A folder's own folders, by name; null for the Main library's.
     *
     * @return list<array{id: int, name: string}>
     */
    public function children(?int $parent): array
    {
        return array_values(array_map(
            fn (object $row): array => ['id' => Value::int($row->id), 'name' => Value::string($row->name)],
            DB::table(MediaTables::FOLDERS)->where('parent_id', $parent)->orderBy('name')->get(['id', 'name'])->all(),
        ));
    }

    /**
     * Every folder, each after its parent and by name among its siblings, with its depth.
     *
     * @return list<array{id: int, name: string, depth: int}>
     */
    public function tree(): array
    {
        $byParent = [];

        foreach (DB::table(MediaTables::FOLDERS)->orderBy('name')->get(['id', 'name', 'parent_id']) as $row) {
            $byParent[$row->parent_id === null ? 0 : Value::int($row->parent_id)][] = ['id' => Value::int($row->id), 'name' => Value::string($row->name)];
        }

        return $this->branch($byParent, 0, 0);
    }

    /**
     * @param  array<int, list<array{id: int, name: string}>>  $byParent
     * @return list<array{id: int, name: string, depth: int}>
     */
    private function branch(array $byParent, int $parent, int $depth): array
    {
        $rows = [];

        foreach ($byParent[$parent] ?? [] as $folder) {
            if ($depth < self::MAX_DEPTH) {
                $rows[] = $folder + ['depth' => $depth];
                array_push($rows, ...$this->branch($byParent, $folder['id'], $depth + 1));
            }
        }

        return $rows;
    }

    /**
     * The folder and the folders above it.
     *
     * @return list<int>
     */
    private function chain(int $folder): array
    {
        $chain = [];
        $current = $folder;

        while ($current !== null && count($chain) < self::MAX_DEPTH) {
            $chain[] = $current;
            $parent = DB::table(MediaTables::FOLDERS)->where('id', $current)->value('parent_id');
            $current = $parent === null ? null : Value::int($parent);
        }

        return $chain;
    }
}
