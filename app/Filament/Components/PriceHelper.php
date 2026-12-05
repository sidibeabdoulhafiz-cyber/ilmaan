<?php

namespace App\Filament\Components;

use App\Models\FeeSetting;
use App\Services\Fees\FeeCalculator;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;

/**
 * CDC 12.1 "price-helper": shown under an amount field, updated live (debounce 300 ms on the field).
 * The typed amount is read both as a displayed price (what you net) and as a target net (what to charge).
 */
final class PriceHelper
{
    public static function make(string $field): Section
    {
        return Section::make('Assistant de prix')
            ->description('Prix unique, tout compris : aucun frais n’est ajouté au moment du paiement.')
            ->compact()
            ->hidden(fn (Get $get): bool => (int) $get($field) <= 0)
            ->schema([
                View::make('filament.price-helper')
                    ->viewData(fn (Get $get): array => self::figures((int) $get($field))),
                Actions::make(array_map(
                    fn (string $key, string $label) => Action::make('use_'.$key)
                        ->label(fn (Get $get): string => $label.' : '.self::format(self::figures((int) $get($field))['suggestions'][$key]['price']))
                        ->color('gray')
                        ->size('sm')
                        ->action(fn (Get $get, Set $set) => $set($field, self::figures((int) $get($field))['suggestions'][$key]['price'])),
                    ['exact', 'step', 'hundred', 'thousand'],
                    ['Utiliser le prix minimal', 'Utiliser l’arrondi', 'Utiliser la centaine', 'Utiliser le millier'],
                )),
            ]);
    }

    /** @return array<string, mixed> */
    public static function figures(int $amount): array
    {
        $settings = FeeSetting::current();
        $calc = new FeeCalculator($settings->toConfig());
        $k = $settings->batch_size;
        $amount = max($amount, 1);

        $min = $calc->minimumPrice($amount, $k);
        $suggest = fn (int $price): array => ['price' => $price, 'net' => $calc->net($price, $k)];

        return [
            'amount' => $amount,
            'batch' => $k,
            'collection' => $calc->collectionFee($amount),
            'withdrawal' => $calc->withdrawalFee($amount, $k),
            'total' => $calc->collectionFee($amount) + $calc->withdrawalFee($amount, $k),
            'net' => $calc->net($amount, $k),
            'small' => $amount < $settings->small_amount_threshold,
            'fixed' => $settings->withdrawal_fixed,
            'step' => $settings->rounding_step,
            'suggestions' => [
                'exact' => $suggest($min),
                'step' => $suggest($calc->roundUp($min, $settings->rounding_step)),
                'hundred' => $suggest($calc->roundUp($min, 100)),
                'thousand' => $suggest($calc->roundUp($min, 1000)),
            ],
        ];
    }

    public static function format(int|float $amount): string
    {
        return number_format((float) $amount, 0, ',', "\u{202F}").' FCFA';
    }
}
