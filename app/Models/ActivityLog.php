<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * One change made by a team member in the admin (CDC 6 « tout changement est journalisé », D058).
 * Secrets are never stored; the log cannot be edited or deleted from the admin and is kept for a year.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $subject_type
 * @property int $subject_id
 * @property string|null $subject_label
 * @property string $event
 * @property array<string, array{old: mixed, new: mixed}>|null $changes
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
class ActivityLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /** Kept this many days. */
    public const KEPT_DAYS = 365;

    /** @var array<class-string<Model>, string> what is logged, with its name in the admin */
    public const TRACKED = [
        AppSetting::class => 'Contenus du site',
        Announcement::class => 'Annonce',
        Page::class => 'Page',
        Post::class => 'Article',
        Pack::class => 'Pack',
        PackCategory::class => 'Catégorie de packs',
        Course::class => 'Formation',
        CourseSession::class => 'Session',
        DigitalProduct::class => 'Produit numérique',
        PortfolioItem::class => 'Réalisation',
        Testimonial::class => 'Témoignage',
        LogoBandItem::class => 'Logo client ou partenaire',
        LegalPage::class => 'Page légale',
        LegalPageVersion::class => 'Version de page légale',
        Form::class => 'Formulaire',
        Coupon::class => 'Code promo',
        Quote::class => 'Devis',
        Invoice::class => 'Facture',
        FeeSetting::class => 'Frais de paiement',
        Space::class => 'Espace',
        Booking::class => 'Réservation',
        Entity::class => 'Entité',
        Redirect::class => 'Redirection',
        RewardRule::class => 'Règle de parrainage',
        User::class => 'Utilisateur',
        Role::class => 'Rôle',
    ];

    public const EVENTS = ['created' => 'Création', 'updated' => 'Modification', 'deleted' => 'Suppression'];

    /** Attribute names whose value is never written to the log. */
    private const SECRET = '/password|token|secret|recovery|api_key|webhook/i';

    /** Columns that change on their own and say nothing about what the person did. */
    private const NOISE = ['updated_at', 'created_at', 'remember_token', 'last_login_at'];

    protected $fillable = ['user_id', 'subject_type', 'subject_id', 'subject_label', 'event', 'changes', 'created_at'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return Builder<ActivityLog> */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(self::KEPT_DAYS));
    }

    /** Logs a change made by a signed-in team member; changes by clients, visitors and scheduled tasks are not. */
    public static function record(Model $model, string $event): void
    {
        $staffId = Auth::guard('staff')->id();
        if ($staffId === null) {
            return;
        }

        $changes = $event === 'updated' ? self::diff($model) : null;
        if ($event === 'updated' && $changes === []) {
            return;
        }

        self::query()->create([
            'user_id' => $staffId,
            'subject_type' => $model::class,
            'subject_id' => (int) $model->getKey(),
            'subject_label' => Str::limit(self::labelOf($model), 190),
            'event' => $event,
            'changes' => $changes,
            'created_at' => now(),
        ]);
    }

    public function typeLabel(): string
    {
        return self::TRACKED[$this->subject_type] ?? class_basename($this->subject_type);
    }

    /** @return array<string, array{old: mixed, new: mixed}> */
    private static function diff(Model $model): array
    {
        $hidden = $model->getHidden();
        $changes = [];
        foreach (array_keys($model->getChanges()) as $key) {
            if (in_array($key, self::NOISE, true)) {
                continue;
            }
            $secret = in_array($key, $hidden, true) || preg_match(self::SECRET, $key) === 1;
            $changes[$key] = $secret
                ? ['old' => '••••', 'new' => '••••']
                : ['old' => self::short($model->getOriginal($key)), 'new' => self::short($model->getAttribute($key))];
        }

        return $changes;
    }

    private static function short(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            $value = $value->value;
        } elseif ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d H:i');
        } elseif (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return is_string($value) ? Str::limit($value, 500) : $value;
    }

    private static function labelOf(Model $model): string
    {
        foreach (['title', 'name', 'author_name', 'code', 'number', 'key', 'email', 'slug', 'host'] as $attribute) {
            $value = $model->getAttribute($attribute);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return '#'.$model->getKey();
    }
}
