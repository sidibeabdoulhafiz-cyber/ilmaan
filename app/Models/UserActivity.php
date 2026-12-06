<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * CDC 13: pages viewed and actions per entity, per user and per day (branch affinity).
 *
 * @property int $id
 * @property int $user_id
 * @property int $entity_id
 * @property Carbon $day
 * @property int $views
 * @property int $actions
 */
class UserActivity extends Model
{
    public $timestamps = false;

    protected $table = 'user_activity';

    protected $fillable = ['user_id', 'entity_id', 'day', 'views', 'actions'];

    protected function casts(): array
    {
        return ['day' => 'date', 'views' => 'integer', 'actions' => 'integer'];
    }

    /** Adds one page view or one action to today's line, in a single query. */
    public static function record(int $userId, int $entityId, bool $isAction = false): void
    {
        static::query()->upsert(
            [['user_id' => $userId, 'entity_id' => $entityId, 'day' => today()->toDateString(), 'views' => $isAction ? 0 : 1, 'actions' => $isAction ? 1 : 0]],
            ['user_id', 'entity_id', 'day'],
            ['views' => DB::raw($isAction ? 'views' : 'views + 1'), 'actions' => DB::raw($isAction ? 'actions + 1' : 'actions')],
        );
    }
}
