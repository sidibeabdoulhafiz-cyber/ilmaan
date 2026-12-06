<?php

namespace App\Support;

use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * What the admin dashboard looks at (CDC 9.1, 18): the chosen branch, never one outside the user's reach, and a period.
 */
final class DashboardScope
{
    public const PERIODS = [7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours', 365 => '12 derniers mois'];

    /**
     * @param  array<int, int>|null  $entityIds  null means every entity
     */
    private function __construct(public readonly ?array $entityIds, public readonly int $days) {}

    /** @param  array<string, mixed>|null  $filters */
    public static function from(?array $filters, ?User $user = null): self
    {
        $user ??= self::user();
        $allowed = $user->accessibleEntityIds();
        $chosen = is_numeric($filters['entity'] ?? null) ? (int) $filters['entity'] : null;
        $days = (int) ($filters['period'] ?? 30);
        $days = array_key_exists($days, self::PERIODS) ? $days : 30;

        if ($chosen !== null && ($allowed === null || in_array($chosen, $allowed, true))) {
            return new self([$chosen], $days);
        }

        return new self($allowed, $days);
    }

    /** @return array<int, string> */
    public static function entityOptions(?User $user = null): array
    {
        $allowed = ($user ?? self::user())->accessibleEntityIds();

        return Entity::query()->where('is_portal', false)->when($allowed !== null, fn (Builder $q) => $q->whereIn('id', $allowed))
            ->orderBy('sort_order')->pluck('name', 'id')->all();
    }

    public function since(): Carbon
    {
        return now()->subDays($this->days - 1)->startOfDay();
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scope(Builder $query, string $column = 'entity_id'): Builder
    {
        return $query->when($this->entityIds !== null, fn (Builder $q) => $q->whereIn($column, $this->entityIds));
    }

    public function periodLabel(): string
    {
        return mb_strtolower(self::PERIODS[$this->days]);
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }
}
