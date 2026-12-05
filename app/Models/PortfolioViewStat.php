<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per case study and per day (CDC 10): anonymous totals only.
 *
 * @property int $id
 * @property int $portfolio_item_id
 * @property string $day
 * @property int $views
 * @property int $visitors
 */
class PortfolioViewStat extends Model
{
    public $timestamps = false;

    protected $fillable = ['portfolio_item_id', 'day', 'views', 'visitors'];
}
