<?php

namespace App\Models;

use App\Enums\DecisionChannel;
use App\Enums\ProjectDecisionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * CDC 9.2 history: date, author and channel of every decision (disputes, revision count). Never edited.
 *
 * @property int $id
 * @property int $project_id
 * @property int $project_stage_id
 * @property ProjectDecisionType $decision
 * @property DecisionChannel $channel
 * @property string|null $comment
 * @property int|null $author_id
 * @property string $author_name
 * @property int|null $recorded_by
 * @property Carbon $created_at
 * @property-read ProjectStage $stage
 */
class ProjectDecision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['project_id', 'project_stage_id', 'decision', 'channel', 'comment', 'author_id', 'author_name', 'recorded_by'];

    protected function casts(): array
    {
        return ['decision' => ProjectDecisionType::class, 'channel' => DecisionChannel::class, 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<ProjectStage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProjectStage::class, 'project_stage_id');
    }
}
