<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

#[Signature('app:create-local-user')]
#[Description('Interactively create an ordinary user account')]
class CreateLocalUser extends Command
{
    use PasswordValidationRules;

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command requires an interactive terminal.');

            return self::FAILURE;
        }

        $name = $this->ask('Name');
        $email = Str::lower(trim((string) $this->ask('Email')));
        $password = $this->secret('Initial password');
        $confirmation = $this->secret('Confirm initial password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;
        $user->role = SystemRole::User;
        $user->save();

        $this->info('User created. The account must verify its email after signing in.');

        return self::SUCCESS;
    }
}
