<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A saved state of a page's title and blocks (CDC 6: blocks are versioned).
 *
 * @property int $id
 * @property int $page_id
 * @property int|null $user_id
 * @property string $title
 * @property array<int, array<string, mixed>>|null $blocks
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
class PageVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['page_id', 'user_id', 'title', 'blocks', 'created_at'];

    protected function casts(): array
    {
        return ['blocks' => 'array'];
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
