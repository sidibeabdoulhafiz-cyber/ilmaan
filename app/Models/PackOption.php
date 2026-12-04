<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $pack_id
 * @property string $name
 * @property int|null $price
 */
class PackOption extends Model
{
    protected $fillable = ['pack_id', 'name', 'price', 'sort_order'];

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class);
    }
}
