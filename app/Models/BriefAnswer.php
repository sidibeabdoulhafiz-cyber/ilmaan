<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $brief_id
 * @property int $brief_question_id
 * @property mixed $value
 */
class BriefAnswer extends Model
{
    protected $fillable = ['brief_id', 'brief_question_id', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    /** @return BelongsTo<BriefQuestion, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(BriefQuestion::class, 'brief_question_id');
    }
}
