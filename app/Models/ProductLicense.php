<?php

namespace App\Models;

use App\Enums\LicenseStatus;
use Database\Factories\ProductLicenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * The right to a digital product, with its access code (CDC 9.3): bought by its holder,
 * or created by the team as a code that its recipient claims from their space.
 *
 * @property int $id
 * @property int $digital_product_id
 * @property int|null $user_id
 * @property int|null $invoice_id
 * @property string $code
 * @property LicenseStatus $status
 * @property string|null $note
 * @property Carbon|null $activated_at
 * @property int $download_count
 * @property Carbon|null $last_downloaded_at
 */
class ProductLicense extends Model
{
    /** @use HasFactory<ProductLicenseFactory> */
    use HasFactory;

    protected $fillable = ['digital_product_id', 'user_id', 'invoice_id', 'code', 'status', 'note', 'activated_at', 'download_count', 'last_downloaded_at'];

    protected function casts(): array
    {
        return ['status' => LicenseStatus::class, 'activated_at' => 'datetime', 'last_downloaded_at' => 'datetime', 'download_count' => 'integer'];
    }

    /** @return BelongsTo<DigitalProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(DigitalProduct::class, 'digital_product_id');
    }

    /** @return BelongsTo<User, $this> */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** "ILM-7K3P-Q9XD": unambiguous characters, easy to read out or type on a phone. */
    public static function newCode(): string
    {
        do {
            $code = 'ILM-'.collect(range(1, 2))->map(fn () => collect(range(1, 4))
                ->map(fn () => '23456789ABCDEFGHJKMNPQRSTUVWXYZ'[random_int(0, 30)])->join(''))->join('-');
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    public static function normalize(string $code): string
    {
        $clean = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
        if (str_starts_with($clean, 'ILM')) {
            $clean = substr($clean, 3);
        }

        return 'ILM-'.substr($clean, 0, 4).'-'.substr($clean, 4, 4);
    }

    public function isActive(): bool
    {
        return $this->status === LicenseStatus::Active;
    }

    public function downloadsLeft(): ?int
    {
        $max = $this->product->max_downloads;

        return $max === null ? null : max(0, $max - $this->download_count);
    }
}
