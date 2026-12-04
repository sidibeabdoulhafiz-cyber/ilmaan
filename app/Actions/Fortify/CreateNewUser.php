<?php

namespace App\Actions\Fortify;

use App\Models\Role;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordRules;

    /** @param  array<string, mixed>  $input */
    public function create(array $input): User
    {
        $input['phone'] = Phone::normalize($input['phone'] ?? null);
        $input['email'] = mb_strtolower(trim((string) ($input['email'] ?? '')));

        Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', 'regex:'.Phone::PATTERN, Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => $input['password'],
            'terms_accepted_at' => now(), // CDC 6.1: timestamped acceptance
        ]);

        if (Role::query()->where('name', Role::CLIENT)->exists()) {
            $user->assignRole(Role::CLIENT);
        }

        return $user;
    }
}
