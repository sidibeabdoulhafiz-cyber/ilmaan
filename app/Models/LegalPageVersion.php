<?php

namespace App\Models;

use Database\Factories\LegalPageVersionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $legal_page_id
 * @property int $number
 * @property string $body
 * @property string|null $change_summary
 * @property Carbon|null $published_at
 * @property int|null $author_id
 * @property-read LegalPage $page
 */
class LegalPageVersion extends Model
{
    /** @use HasFactory<LegalPageVersionFactory> */
    use HasFactory;

    protected $fillable = ['legal_page_id', 'number', 'body', 'change_summary', 'published_at', 'author_id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** @return BelongsTo<LegalPage, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(LegalPage::class, 'legal_page_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Published (or scheduled and now due): frozen from then on. */
    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    /** Markdown rendered without raw HTML or unsafe links. */
    public function bodyHtml(): string
    {
        return Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** @param  Builder<LegalPageVersion>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
