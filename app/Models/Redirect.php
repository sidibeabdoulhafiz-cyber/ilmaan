<?php

namespace App\Models;

use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A permanent (or temporary) redirect from an old address (CDC 5).
 *
 * @property int $id
 * @property string $from_path
 * @property string $to_url
 * @property int $status_code
 * @property int $hits
 * @property Carbon|null $last_hit_at
 */
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory;

    protected $fillable = ['from_path', 'to_url', 'status_code'];

    protected function casts(): array
    {
        return ['last_hit_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $redirect->from_path = self::normalizePath($redirect->from_path);
        });
    }

    /** "/Old/Path/?x=1" -> "/old/path" (query strings are ignored). */
    public static function normalizePath(string $path): string
    {
        $path = (string) parse_url(trim($path), PHP_URL_PATH);

        return '/'.trim(mb_strtolower(rawurldecode($path)), '/');
    }

    /**
     * Records that a public address moved: old -> new, and earlier redirects to the old address now point to the new one.
     */
    public static function recordMove(string $oldUrl, string $newUrl): void
    {
        $from = self::normalizePath($oldUrl);
        $to = self::normalizePath($newUrl);
        if ($from === $to) {
            return;
        }

        self::query()->where('from_path', $to)->delete(); // the new address is live again
        self::query()->whereIn('to_url', [$from, url($from)])->update(['to_url' => $to]);
        self::query()->updateOrCreate(['from_path' => $from], ['to_url' => $to, 'status_code' => 301]);
    }
}
