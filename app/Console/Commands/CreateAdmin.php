<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

#[Signature('portal:create-admin {email} {name}')]
#[Description('Create the first admin account and print a link to set its password')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));

        $user = User::firstOrNew(['email' => $email]);
        $user->fill([
            'name' => $this->argument('name'),
            'role' => Role::Admin,
            'is_active' => true,
        ]);
        $user->password ??= Str::random(40);
        $user->save();

        $url = route('password.reset', ['token' => Password::createToken($user), 'email' => $email]);

        $this->info("Admin account ready for {$email}.");
        $this->line("Set the password here: {$url}");

        return self::SUCCESS;
    }
}
