<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts for local and staging only. Shared demo password: "Ilmaan-demo-2026!".
 * Staff accounts must enrol the authenticator app (TOTP) at first sign-in.
 */
class DemoUserSeeder extends Seeder
{
    public const PASSWORD = 'Ilmaan-demo-2026!';

    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $users = [
            ['admin@ilmaan.test', 'Administrateur démo', 'admin', null],
            ['creative@ilmaan.test', 'Responsable Creative démo', 'creative-manager', null],
            ['chef.designer@ilmaan.test', 'Chef designer démo', 'chief-designer', null],
            ['designer@ilmaan.test', 'Designer démo', 'designer', null],
            ['academy@ilmaan.test', 'Responsable Academy démo', 'academy-manager', null],
            ['formateur@ilmaan.test', 'Formateur démo', 'trainer', null],
            ['client@ilmaan.test', 'Client démo', 'client', '+2250700000001'],
        ];

        foreach ($users as [$email, $name, $role, $phone]) {
            $user = User::query()->updateOrCreate(['email' => $email], [
                'name' => $name, 'phone' => $phone, 'password' => self::PASSWORD, 'terms_accepted_at' => now(), 'email_verified_at' => now(),
            ]);
            $user->syncRoles([$role]);
        }
    }
}
