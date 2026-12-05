<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A heart from a signed-in client (CDC 10); listed in « Mes favoris ».
 *
 * @property int $id
 * @property int $portfolio_item_id
 * @property int $user_id
 */
class PortfolioReaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['portfolio_item_id', 'user_id'];

    /** @return BelongsTo<PortfolioItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(PortfolioItem::class, 'portfolio_item_id');
    }
}
