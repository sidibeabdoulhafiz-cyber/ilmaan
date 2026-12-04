<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Checks the payment configuration without printing any secret. */
#[Signature('payments:check')]
#[Description('Check the payment gateway configuration')]
class CheckPaymentConfig extends Command
{
    public function handle(): int
    {
        $gateway = (string) config('payments.default');
        $this->line('Passerelle : '.$gateway);

        if ($gateway === 'fake') {
            if (app()->isProduction()) {
                $this->error('La passerelle de test est interdite en production.');

                return self::FAILURE;
            }
            $this->info('Passerelle de test active (aucun paiement réel).');

            return self::SUCCESS;
        }

        $key = (string) config('payments.saspay.api_key');
        $expected = app()->isProduction() ? 'sk_live_' : 'sk_test_';
        $errors = array_filter([
            $key === '' ? 'Clé API absente (SASPAY_API_KEY).' : null,
            $key !== '' && ! str_starts_with($key, $expected) ? 'La clé doit commencer par '.$expected.' dans cet environnement.' : null,
            (string) config('payments.saspay.webhook_secret') === '' ? 'Secret de webhook absent (SASPAY_WEBHOOK_SECRET).' : null,
            ! str_starts_with((string) config('payments.saspay.base_url'), 'https://') ? 'URL de base invalide.' : null,
        ]);

        foreach ($errors as $error) {
            $this->error($error);
        }
        if ($errors === []) {
            $this->info('Configuration complète. URL : '.config('payments.saspay.base_url').' ; webhook : '.route('payments.webhook', 'saspay'));
        }

        return $errors === [] ? self::SUCCESS : self::FAILURE;
    }
}
