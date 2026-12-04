<?php

namespace App\Models;

use App\Enums\BriefStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $brief_template_id
 * @property int $entity_id
 * @property int $user_id
 * @property int|null $pack_id
 * @property int|null $quote_id
 * @property BriefStatus $status
 * @property int $current_step
 * @property Carbon|null $submitted_at
 * @property Carbon|null $validated_at
 * @property Carbon|null $updated_at
 */
class Brief extends Model
{
    protected $fillable = ['brief_template_id', 'entity_id', 'user_id', 'pack_id', 'quote_id', 'status', 'current_step', 'submitted_at', 'validated_at'];

    protected function casts(): array
    {
        return ['status' => BriefStatus::class, 'submitted_at' => 'datetime', 'validated_at' => 'datetime'];
    }

    /** @return BelongsTo<BriefTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(BriefTemplate::class, 'brief_template_id');
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class);
    }

    /** @return BelongsTo<Quote, $this> */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /** @return HasMany<BriefAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(BriefAnswer::class);
    }

    public function isEditable(): bool
    {
        return $this->status === BriefStatus::Draft;
    }

    /** @return array<string, mixed> Answers keyed by question name. */
    public function answerMap(): array
    {
        $this->loadMissing('answers.question');

        return $this->answers->mapWithKeys(fn (BriefAnswer $a): array => [$a->question->name => $a->value])->all();
    }
}
