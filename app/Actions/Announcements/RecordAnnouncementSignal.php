<?php

namespace App\Actions\Announcements;

use App\Models\Announcement;
use App\Models\AnnouncementStat;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

/**
 * CDC 18 A/B tests: a view or a click of an announcement, sent by the browser (robots rarely run scripts).
 * Counted once per visit and per 30 minutes, so reloads do not inflate it; only daily totals are stored.
 */
class RecordAnnouncementSignal
{
    public const WINDOW_SECONDS = 1800;

    /** @param  'view'|'click'  $event */
    public function __invoke(Announcement $announcement, string $event, Session $session): bool
    {
        $key = 'ann_signal.'.$event.'.'.$announcement->id;
        $last = $session->get($key);
        if (is_int($last) && now()->getTimestamp() - $last < self::WINDOW_SECONDS) {
            return false;
        }
        $session->put($key, now()->getTimestamp());

        DB::transaction(function () use ($announcement, $event): void {
            $stat = AnnouncementStat::query()->lockForUpdate()->firstOrCreate(
                ['announcement_id' => $announcement->id, 'day' => now()->toDateString()],
                ['views' => 0, 'clicks' => 0],
            );
            $stat->increment($event === 'click' ? 'clicks' : 'views');
        });

        return true;
    }
}
