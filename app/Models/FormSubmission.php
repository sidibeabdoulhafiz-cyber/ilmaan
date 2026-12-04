<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $form_id
 * @property int $entity_id
 * @property int|null $user_id
 * @property int|null $quote_id
 * @property array<string, mixed> $data
 * @property string|null $email
 * @property SubmissionStatus $status
 * @property string|null $notes
 * @property string|null $source_path
 * @property array<string, string>|null $utm
 * @property string|null $device
 * @property Carbon|null $handled_at
 * @property Carbon|null $created_at
 */
class FormSubmission extends Model
{
    protected $fillable = ['form_id', 'entity_id', 'user_id', 'quote_id', 'data', 'email', 'status', 'notes', 'source_path', 'utm', 'device', 'handled_at'];

    protected function casts(): array
    {
        return ['data' => 'array', 'utm' => 'array', 'status' => SubmissionStatus::class, 'handled_at' => 'datetime'];
    }

    /** @return BelongsTo<Form, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<Quote, $this> */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /** CDC 8.1: target response delay exceeded. */
    public function isLate(): bool
    {
        $sla = $this->form->sla_hours;

        return $this->status === SubmissionStatus::New && $sla !== null && $this->created_at?->copy()->addHours($sla)->isPast() === true;
    }

    public function answer(string $name): mixed
    {
        return $this->data[$name] ?? null;
    }
}
