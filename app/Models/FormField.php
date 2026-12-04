<?php

namespace App\Models;

use App\Contracts\DynamicField;
use App\Enums\FieldType;
use App\Models\Concerns\ActsAsDynamicField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $form_id
 * @property string|null $help
 * @property string|null $placeholder
 * @property int $sort_order
 */
class FormField extends Model implements DynamicField
{
    use ActsAsDynamicField;

    protected $fillable = ['form_id', 'type', 'name', 'label', 'help', 'placeholder', 'is_required', 'options', 'conditions', 'sort_order'];

    protected function casts(): array
    {
        return ['type' => FieldType::class, 'is_required' => 'boolean', 'options' => 'array', 'conditions' => 'array'];
    }

    /** @return BelongsTo<Form, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
}
