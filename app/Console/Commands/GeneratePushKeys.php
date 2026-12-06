<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/** CDC 13.2: creates the application's VAPID key pair once; the keys go in the server's environment, never in Git. */
class GeneratePushKeys extends Command
{
    protected $signature = 'push:keys';

    protected $description = 'Generate a VAPID key pair for web push (copy them into the environment once)';

    public function handle(): int
    {
        if (filled(config('services.webpush.private_key'))) {
            $this->warn('Keys are already set: changing them cuts off every existing subscription.');
            if (! $this->confirm('Generate new keys anyway?')) {
                return self::SUCCESS;
            }
        }

        $keys = VAPID::createVapidKeys();
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);

        return self::SUCCESS;
    }
}
