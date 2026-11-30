<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateSeller extends Command
{
    protected $signature = 'seller:create {--role=owner : owner, staff, or cashier}';

    protected $description = 'Create a named seller account using an interactive password prompt';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        $identity = Validator::make([
            'name' => trim((string) $this->ask('Seller name')),
            'email' => Str::lower(trim((string) $this->ask('Seller email'))),
            'role' => $this->option('role'),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'role' => ['required', Rule::in(Admin::ROLES)],
        ]);

        if ($identity->fails()) {
            foreach ($identity->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (at least 14 characters)', false);
        $confirmation = (string) $this->secret('Confirm password', false);
        if (strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('Use a password between 14 characters and 72 bytes, with no null byte.');

            return self::FAILURE;
        }

        $credentials = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => ['required', 'confirmed', Password::min(14)],
        ]);
        if ($credentials->fails()) {
            foreach ($credentials->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $details = $identity->validated();
        $admin = new Admin(['name' => $details['name'], 'email' => $details['email'], 'password' => $password]);
        $admin->role = $details['role'];
        $admin->save();

        $this->info('Seller account created.');

        return self::SUCCESS;
    }
}
