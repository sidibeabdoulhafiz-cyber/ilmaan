<?php

namespace App\Support;

use App\Models\Announcement;
use Illuminate\Support\Collection;

/**
 * CDC 18 A/B tests of banners: the versions of a tested announcement, their click rates and a plain verdict.
 * A version wins only with enough views and a clear gap (two-proportion test at 95 %).
 */
final class AbTest
{
    public const MIN_VIEWS = 100;

    /**
     * @return Collection<int, array{announcement: Announcement, label: string, views: int, clicks: int, rate: float}>
     */
    public static function results(Announcement $parent): Collection
    {
        return collect([$parent])->merge($parent->variants()->orderBy('id')->get())
            ->values()
            ->map(function (Announcement $version, int $index): array {
                $views = (int) $version->stats()->sum('views');
                $clicks = (int) $version->stats()->sum('clicks');

                return [
                    'announcement' => $version, 'label' => 'Version '.chr(65 + $index), 'views' => $views, 'clicks' => $clicks,
                    'rate' => $views > 0 ? $clicks / (float) $views : 0.0,
                ];
            });
    }

    /**
     * @param  Collection<int, array{announcement: Announcement, label: string, views: int, clicks: int, rate: float}>  $results
     */
    public static function verdict(Collection $results): string
    {
        if ($results->count() < 2) {
            return 'Aucune variante : ajoutez-en une pour lancer le test.';
        }
        if ($results->contains(fn (array $r): bool => $r['views'] < self::MIN_VIEWS)) {
            return 'Pas encore assez de données : il faut au moins '.self::MIN_VIEWS.' vues par version.';
        }
        $best = $results->sortByDesc('rate')->first();
        $beatsAll = $results->reject(fn (array $r): bool => $r['announcement']->is($best['announcement']))
            ->every(fn (array $r): bool => self::zScore($best, $r) >= 1.96);

        return $beatsAll
            ? $best['label'].' fait clairement mieux ('.self::percent($best['rate']).' de clics). Vous pouvez la garder.'
            : 'Pas de différence nette pour l’instant : laissez le test tourner.';
    }

    public static function percent(float $rate): string
    {
        return number_format($rate * 100, 1, ',', ' ').' %';
    }

    /**
     * @param  array{views: int, clicks: int, rate: float}  $a
     * @param  array{views: int, clicks: int, rate: float}  $b
     */
    private static function zScore(array $a, array $b): float
    {
        $pooled = ($a['clicks'] + $b['clicks']) / ($a['views'] + $b['views']);
        $error = sqrt($pooled * (1 - $pooled) * (1 / $a['views'] + 1 / $b['views']));

        return $error > 0 ? ($a['rate'] - $b['rate']) / $error : 0.0;
    }

    /** Keeps one version: its content goes to the tested announcement and every variant stops. */
    public static function keep(Announcement $winner): void
    {
        $parent = $winner->parent ?? $winner;
        if ($winner->isVariant()) {
            $parent->update($winner->only(['template', 'title', 'text', 'image_path', 'button_label', 'button_url', 'coupon_id', 'tone']));
        }
        $parent->variants()->update(['is_published' => false]);
    }
}
