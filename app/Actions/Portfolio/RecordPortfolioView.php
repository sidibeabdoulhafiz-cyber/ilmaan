<?php

namespace App\Actions\Portfolio;

use App\Models\PortfolioItem;
use App\Models\PortfolioViewStat;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

/**
 * CDC 10 views: counted from a browser beacon (robots rarely run scripts), never twice for a reload in the same session
 * (30 minutes), and one unique visitor per session and per day. Only daily totals are stored: no personal data.
 */
class RecordPortfolioView
{
    public const RELOAD_WINDOW_SECONDS = 1800;

    public function __invoke(PortfolioItem $item, Session $session): bool
    {
        $key = 'portfolio_seen.'.$item->id;
        /** @var array{at?: int, day?: string} $seen */
        $seen = (array) $session->get($key, []);
        $now = now();
        if (isset($seen['at']) && $now->getTimestamp() - $seen['at'] < self::RELOAD_WINDOW_SECONDS) {
            return false;
        }
        $newVisitor = ($seen['day'] ?? null) !== $now->toDateString();
        $session->put($key, ['at' => $now->getTimestamp(), 'day' => $now->toDateString()]);

        DB::transaction(function () use ($item, $now, $newVisitor): void {
            $stat = PortfolioViewStat::query()->lockForUpdate()->firstOrCreate(
                ['portfolio_item_id' => $item->id, 'day' => $now->toDateString()],
                ['views' => 0, 'visitors' => 0],
            );
            $stat->increment('views', 1, $newVisitor ? ['visitors' => $stat->visitors + 1] : []);
        });

        return true;
    }
}
