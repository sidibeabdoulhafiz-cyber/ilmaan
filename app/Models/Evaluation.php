<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The satisfaction form a participant fills in after the session (CDC 9.3).
 *
 * @property int $id
 * @property int $enrollment_id
 * @property int $rating
 * @property bool|null $would_recommend
 * @property string|null $comment
 */
class Evaluation extends Model
{
    protected $fillable = ['enrollment_id', 'rating', 'would_recommend', 'comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'would_recommend' => 'boolean'];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
