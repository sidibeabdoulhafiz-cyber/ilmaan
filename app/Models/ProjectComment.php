<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $project_id
 * @property int|null $user_id
 * @property bool $from_team
 * @property string $body
 * @property Carbon $created_at
 * @property-read User|null $author
 */
class ProjectComment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['project_id', 'user_id', 'from_team', 'body'];

    protected function casts(): array
    {
        return ['from_team' => 'boolean', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
