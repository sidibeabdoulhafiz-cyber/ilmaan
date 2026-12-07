<?php

namespace App\Models;

use App\Actions\Auth\SendVerificationCode;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * One account for clients and staff (CDC 2.1, 3). Staff access is granted by a team role.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property Carbon|null $birth_date
 * @property Carbon|null $deletion_requested_at
 * @property bool $email_consent
 * @property bool $sms_consent
 * @property array<int, string>|null $topics
 * @property string|null $app_authentication_secret
 * @property array<int, string>|null $app_authentication_recovery_codes
 */
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    use \Illuminate\Auth\MustVerifyEmail;

    protected string $guard_name = 'web';

    protected $fillable = ['name', 'email', 'phone', 'password', 'terms_accepted_at', 'legal_acceptances'];

    protected $hidden = ['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'];

    /** CDC 13: a 6-digit code by email, not a link (Registered event and the confirmation page). */
    public function sendEmailVerificationNotification(): void
    {
        app(SendVerificationCode::class)($this);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'birth_date' => 'date',
            'deletion_requested_at' => 'datetime',
            'email_consent' => 'boolean',
            'sms_consent' => 'boolean',
            'topics' => 'array',
            'legal_acceptances' => 'array',
            'password' => 'hashed',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    /** @return HasOne<PartnerProfile, $this> */
    public function partnerProfile(): HasOne
    {
        return $this->hasOne(PartnerProfile::class);
    }

    public function isTeamMember(): bool
    {
        return $this->roles()->where('is_team', true)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    /**
     * Entity ids this user may manage; null means every entity.
     *
     * @return array<int, int>|null
     */
    public function accessibleEntityIds(): ?array
    {
        /** @var Collection<int, Role> $roles */
        $roles = $this->roles()->with('entities:id')->get();

        if ($roles->contains(fn (Role $role) => $role->all_entities || $role->isProtected())) {
            return null;
        }

        return $roles->flatMap(fn (Role $role) => $role->entities->pluck('id'))->unique()->values()->all();
    }

    public function canAccessEntity(int $entityId): bool
    {
        $ids = $this->accessibleEntityIds();

        return $ids === null || in_array($entityId, $ids, true);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isTeamMember();
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /** @return array<int, string>|null */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /** @param  array<int, string>|null  $codes */
    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }
}
