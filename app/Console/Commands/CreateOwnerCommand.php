<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('solta:create-owner')]
#[Description('Create an admin with the owner role (they set up two-factor sign-in at first sign-in)')]
class CreateOwnerCommand extends Command
{
    public function handle(): int
    {
        $name = text('Name', required: true);
        $email = text('Email address', required: true, validate: fn (string $value): ?string => Validator::make(
            ['email' => $value], ['email' => ['email', 'unique:users,email']],
        )->errors()->first('email') ?: null);
        $secret = password('Password (at least 12 characters)', required: true, validate: fn (string $value): ?string => strlen($value) < 12 ? 'Use at least 12 characters.' : null);

        $user = new User;
        $user->forceFill(['name' => $name, 'email' => $email, 'password' => $secret, 'is_admin' => true, 'role' => UserRole::Owner])->save();

        $this->components->info("Owner {$user->email} created. Sign in at /admin to set up two-factor sign-in and save the recovery codes.");

        return self::SUCCESS;
    }
}
