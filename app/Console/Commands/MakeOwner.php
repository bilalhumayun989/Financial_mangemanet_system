<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('app:make-owner {email : The email used to log in} {--password= : Asked for when left out} {--name= : Shown in the top bar}')]
#[Description('Create an owner login, or give an existing login full access and a new password')]
class MakeOwner extends Command
{
    public function handle(): int
    {
        $email = Str::lower((string) $this->argument('email'));
        $password = $this->option('password') ?? $this->secret('Password (at least 8 characters)');
        $validator = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill([
            'name' => $this->option('name') ?? $user->name ?? Str::ucfirst(Str::before($email, '@')),
            'password' => $password,
            'role_id' => null,
            'is_owner' => true,
            'is_active' => true,
        ])->save();
        $this->info("{$user->name} ({$user->email}) is an owner and can log in now.");

        return self::SUCCESS;
    }
}
