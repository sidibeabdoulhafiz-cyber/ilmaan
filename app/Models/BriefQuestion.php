<?php

namespace App\Models;

use App\Contracts\DynamicField;
use App\Enums\FieldType;
use App\Models\Concerns\ActsAsDynamicField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $brief_template_id
 * @property string $section
 * @property string|null $example
 * @property int $sort_order
 */
class BriefQuestion extends Model implements DynamicField
{
    use ActsAsDynamicField;

    protected $fillable = ['brief_template_id', 'section', 'type', 'name', 'label', 'help', 'example', 'is_required', 'options', 'conditions', 'sort_order'];

    protected function casts(): array
    {
        return ['type' => FieldType::class, 'is_required' => 'boolean', 'options' => 'array', 'conditions' => 'array'];
    }

    /** @return BelongsTo<BriefTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(BriefTemplate::class, 'brief_template_id');
    }
}
