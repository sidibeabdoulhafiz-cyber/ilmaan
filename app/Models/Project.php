<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\ProjectStatus;
use App\Enums\StageStatus;
use App\Enums\TrackingMode;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $number
 * @property int $entity_id
 * @property int $user_id
 * @property int|null $brief_id
 * @property int|null $quote_id
 * @property int|null $pack_id
 * @property string $title
 * @property ProjectStatus $status
 * @property TrackingMode $tracking_mode
 * @property int|null $designer_id
 * @property string|null $designer_name
 * @property int $revisions_included
 * @property Carbon|null $due_on
 * @property string|null $delivery_url
 * @property string|null $delivery_path
 * @property Carbon|null $delivered_at
 * @property Carbon|null $delivery_reminded_at
 * @property Carbon|null $created_at
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $fillable = [
        'number', 'entity_id', 'user_id', 'brief_id', 'quote_id', 'pack_id', 'title', 'status', 'tracking_mode',
        'designer_id', 'designer_name', 'revisions_included', 'due_on', 'delivery_url', 'delivery_path', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'tracking_mode' => TrackingMode::class,
            'revisions_included' => 'integer',
            'due_on' => 'date',
            'delivered_at' => 'datetime',
            'delivery_reminded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<Brief, $this> */
    public function brief(): BelongsTo
    {
        return $this->belongsTo(Brief::class);
    }

    /** @return BelongsTo<Quote, $this> */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class);
    }

    /** @return HasMany<ProjectStage, $this> */
    public function stages(): HasMany
    {
        return $this->hasMany(ProjectStage::class)->orderBy('position');
    }

    /** @return HasMany<ProjectDecision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(ProjectDecision::class)->latest('id');
    }

    /** @return HasMany<ProjectComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(ProjectComment::class)->oldest('id');
    }

    /** The first stage that is not approved yet (null once every stage is approved). */
    public function currentStage(): ?ProjectStage
    {
        return $this->stages->first(fn (ProjectStage $stage): bool => $stage->status !== StageStatus::Approved);
    }

    public function revisionsUsed(): int
    {
        return $this->decisions()->whereIn('decision', ['changes_requested', 'rejected'])->count();
    }

    public function assigneeName(): ?string
    {
        return $this->designer->name ?? $this->designer_name;
    }

    /**
     * CDC 9.2: final files only once the quote is paid in full. A paid deposit alone is not enough,
     * even while the balance invoice is not issued yet.
     */
    public function isPaidUp(): bool
    {
        $quote = $this->quote_id !== null ? Quote::query()->find($this->quote_id) : null;
        if ($quote === null || $quote->total <= 0) {
            return false;
        }
        $paid = (int) Invoice::query()->where('quote_id', $quote->id)->where('status', InvoiceStatus::Paid->value)->sum('amount');

        return $paid >= $quote->total;
    }

    public function hasDelivery(): bool
    {
        return $this->delivery_url !== null || $this->delivery_path !== null;
    }

    /**
     * Staff scope: entities they manage; a designer without the projects.view permission only sees projects assigned to them.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $ids = $user->accessibleEntityIds();
        $query->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
        if (! $user->can('projects.view')) {
            $query->where('designer_id', $user->id);
        }
    }
}
