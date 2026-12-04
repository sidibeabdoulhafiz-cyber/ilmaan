<?php

namespace App\Models;

use App\Services\Fees\FeeConfig;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row table of Mobile Money fee parameters (CDC 12.1).
 *
 * @property float $collection_rate
 * @property int $collection_min
 * @property float $withdrawal_rate
 * @property int $withdrawal_fixed
 * @property int $batch_size
 * @property int $rounding_step
 * @property int $small_amount_threshold
 */
class FeeSetting extends Model
{
    protected $fillable = [
        'collection_rate', 'collection_min', 'withdrawal_rate', 'withdrawal_fixed',
        'batch_size', 'rounding_step', 'small_amount_threshold',
    ];

    protected function casts(): array
    {
        return [
            'collection_rate' => 'float',
            'withdrawal_rate' => 'float',
            'collection_min' => 'integer',
            'withdrawal_fixed' => 'integer',
            'batch_size' => 'integer',
            'rounding_step' => 'integer',
            'small_amount_threshold' => 'integer',
        ];
    }

    /** Values of the owner's current client guide; the withdrawal fees are still to confirm with the provider (Q01). */
    public const DEFAULTS = [
        'collection_rate' => 0.039,
        'collection_min' => 8,
        'withdrawal_rate' => 0.032,
        'withdrawal_fixed' => 50,
        'batch_size' => 10,
        'rounding_step' => 50,
        'small_amount_threshold' => 1500,
    ];

    public static function current(): self
    {
        return self::query()->firstOrCreate([], self::DEFAULTS);
    }

    public function toConfig(): FeeConfig
    {
        return new FeeConfig(
            collectionRate: $this->collection_rate,
            collectionMin: $this->collection_min,
            withdrawalRate: $this->withdrawal_rate,
            withdrawalFixed: $this->withdrawal_fixed,
        );
    }
}
