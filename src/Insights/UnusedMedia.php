<?php

declare(strict_types=1);

namespace LynxCms\Media\Insights;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use LynxCms\Core\Support\Value;
use LynxCms\Insights\Insight;
use LynxCms\Insights\InsightPeriod;
use LynxCms\Insights\InsightSource;
use LynxCms\Insights\InsightText;
use LynxCms\Media\Library\LibraryTypes;
use LynxCms\Media\MediaTables;

/**
 * Files no live, draft or trashed page has used for 30 days (ADR-0163), with their count and size.
 * It only informs: insights may not plan deletions (ADR-0155), so its text points to the library's
 * Unused filter. A file no page ever used counts from its upload.
 *
 * @internal
 */
final readonly class UnusedMedia implements InsightSource
{
    /** Days a file stays unused before the report names it. */
    public const int DAYS = 30;

    private const string KEY = 'lynx-media::insights.unused_media';

    private const int BYTES_PER_MEGABYTE = 1_048_576;

    public function key(): string
    {
        return 'unused-media';
    }

    public function label(): string
    {
        return Value::string(__(self::KEY.'.label'));
    }

    public function insights(InsightPeriod $period): array
    {
        $query = $this->unused();
        $count = (clone $query)->count();

        if ($count === 0) {
            return [];
        }

        $megabytes = round(Value::int($query->sum('bytes')) / self::BYTES_PER_MEGABYTE, 1);
        $replace = ['count' => $count, 'days' => self::DAYS];

        return [new Insight(
            title: new InsightText(self::KEY.'.title', $replace, $count),
            reason: new InsightText(self::KEY.'.reason', $replace),
            evidence: [
                ['label' => new InsightText(self::KEY.'.evidence.files'), 'value' => $count],
                ['label' => new InsightText(self::KEY.'.evidence.megabytes'), 'value' => $megabytes],
            ],
            weight: (float) $count,
            subject: 'unused-media',
        )];
    }

    /** The rows of files without a usage since the cutoff. */
    private function unused(): Builder
    {
        $cutoff = now()->subDays(self::DAYS);

        return LibraryTypes::whereMedia(DB::table(MediaTables::MEDIA))
            ->whereNotExists(fn (Builder $usages) => $usages->selectRaw('1')->from(MediaTables::USAGES)->whereColumn(MediaTables::USAGES.'.media_id', MediaTables::MEDIA.'.id'))
            ->where(fn (Builder $since) => $since->where('unused_since', '<', $cutoff)
                ->orWhere(fn (Builder $never) => $never->whereNull('unused_since')->where('created_at', '<', $cutoff)));
    }
}
