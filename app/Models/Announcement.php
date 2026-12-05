<?php

namespace App\Models;

use App\Enums\AnnouncementKind;
use App\Enums\AnnouncementTemplate;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * CDC 6: an announcement or special banner, scheduled and targeted.
 *
 * @property int $id
 * @property int|null $entity_id
 * @property AnnouncementKind $kind
 * @property AnnouncementTemplate|null $template
 * @property string|null $title
 * @property string|null $text
 * @property string|null $image_path
 * @property string|null $button_label
 * @property string|null $button_url
 * @property int|null $coupon_id
 * @property bool $countdown
 * @property string $tone
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property int $priority
 * @property string $frequency
 * @property string $audience
 * @property string $device
 * @property array<int, string>|null $pages
 * @property bool $is_published
 */
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    /** Colours from the entity's palette. */
    public const TONES = ['primary' => 'Couleur principale', 'accent' => 'Couleur d’accent', 'dark' => 'Sombre', 'light' => 'Clair'];

    public const FREQUENCIES = ['always' => 'À chaque page (fermeture mémorisée pour la visite)', 'session' => 'Une fois par visite', 'daily' => 'Une fois par jour', 'once' => 'Une seule fois'];

    public const AUDIENCES = ['all' => 'Tout le monde', 'guests' => 'Visiteurs non connectés', 'members' => 'Clients connectés'];

    public const DEVICES = ['all' => 'Mobile et ordinateur', 'mobile' => 'Mobile seulement', 'desktop' => 'Ordinateur seulement'];

    protected $fillable = [
        'entity_id', 'kind', 'template', 'title', 'text', 'image_path', 'button_label', 'button_url', 'coupon_id', 'countdown', 'tone',
        'starts_at', 'ends_at', 'priority', 'frequency', 'audience', 'device', 'pages', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'kind' => AnnouncementKind::class,
            'template' => AnnouncementTemplate::class,
            'countdown' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'priority' => 'integer',
            'pages' => 'array',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Announcement $announcement) => $announcement->image_path !== null ? Storage::disk('site')->delete($announcement->image_path) : null);
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Published and within its dates, for one site (its own or every site).
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeLiveOn(Builder $query, Entity $entity): void
    {
        $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('entity_id')->orWhere('entity_id', $entity->id))
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** Page and audience targeting, checked on the server. Device and frequency are applied in the browser. */
    public function targets(Request $request): bool
    {
        $signedIn = auth('web')->check();
        if (($this->audience === 'guests' && $signedIn) || ($this->audience === 'members' && ! $signedIn)) {
            return false;
        }
        $pages = array_filter((array) $this->pages);
        $path = '/'.trim($request->path(), '/');

        return $pages === [] || collect($pages)->contains(fn (string $page): bool => Str::is('/'.trim($page, '/'), $path));
    }

    /** The button's address, carrying the linked promo code (?promo=CODE). */
    public function buttonHref(): ?string
    {
        if (blank($this->button_url)) {
            return null;
        }
        if ($this->coupon === null) {
            return $this->button_url;
        }
        [$base, $fragment] = array_pad(explode('#', $this->button_url, 2), 2, null);

        return $base.(str_contains($base, '?') ? '&' : '?').'promo='.rawurlencode($this->coupon->code).($fragment !== null ? '#'.$fragment : '');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path !== null ? Storage::disk('site')->url($this->image_path) : null;
    }

    /** Changes with every edit, so a closed announcement comes back once it is changed. */
    public function memoryKey(): string
    {
        return 'ilm-ann-'.$this->id.'-'.$this->updated_at->timestamp;
    }
}
