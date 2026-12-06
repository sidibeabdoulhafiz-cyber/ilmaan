<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Daily views and clicks of one announcement (CDC 18, A/B tests): anonymous totals only.
 *
 * @property int $id
 * @property int $announcement_id
 * @property string $day
 * @property int $views
 * @property int $clicks
 */
class AnnouncementStat extends Model
{
    public $timestamps = false;

    protected $fillable = ['announcement_id', 'day', 'views', 'clicks'];

    protected function casts(): array
    {
        return ['views' => 'integer', 'clicks' => 'integer'];
    }

    /** @return BelongsTo<Announcement, $this> */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }
}
