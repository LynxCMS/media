<?php

declare(strict_types=1);

namespace LynxCms\Media\Library;

/**
 * The page links of a paged list of files: the first, the last, and the pages around the current
 * one, with null where pages are left out.
 *
 * @internal
 */
final class LibraryPages
{
    /** Pages shown on each side of the current one. */
    private const int WINDOW = 2;

    /** @return list<int|null> */
    public static function links(int $current, int $lastPage): array
    {
        $links = [];

        foreach (range(1, $lastPage) as $page) {
            if ($page === 1 || $page === $lastPage || abs($page - $current) <= self::WINDOW) {
                $links[] = $page;
            } elseif (end($links) !== null) {
                $links[] = null;
            }
        }

        return $links;
    }
}
