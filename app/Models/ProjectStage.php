<?php

namespace App\Models;

use App\Enums\ProjectStageKey;
use App\Enums\StageStatus;
use App\Support\EntitySettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property int $project_id
 * @property ProjectStageKey $stage
 * @property int $position
 * @property StageStatus $status
 * @property string|null $preview_path
 * @property string|null $external_url
 * @property string|null $note
 * @property Carbon|null $sent_at
 * @property Carbon|null $reminded_at
 * @property Carbon|null $decided_at
 * @property-read Project $project
 */
class ProjectStage extends Model
{
    protected $fillable = ['project_id', 'stage', 'position', 'status', 'preview_path', 'external_url', 'note', 'sent_at', 'reminded_at', 'decided_at'];

    protected function casts(): array
    {
        return [
            'stage' => ProjectStageKey::class,
            'status' => StageStatus::class,
            'sent_at' => 'datetime',
            'reminded_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function label(): string
    {
        return $this->stage->label();
    }

    public function isAwaitingClient(): bool
    {
        return $this->status === StageStatus::AwaitingClient;
    }

    /** CDC 9.2: signed, time-limited link the client opens without signing in. It stops working once a decision is recorded. */
    public function validationUrl(): string
    {
        $days = (int) (new EntitySettings($this->project->entity))->get('projects.link_validity_days', 14);

        return URL::temporarySignedRoute('validation.show', now()->addDays(max(1, $days)), ['stage' => $this->id]);
    }

    public function previewUrlFor(bool $signed): ?string
    {
        if ($this->preview_path === null) {
            return null;
        }

        return $signed
            ? URL::temporarySignedRoute('validation.preview', now()->addHours(2), ['stage' => $this->id])
            : route('client.projects.preview', ['project' => $this->project_id, 'stage' => $this->id]);
    }
}
