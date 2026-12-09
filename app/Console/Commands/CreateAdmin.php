<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Rules\PasswordBytes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {email}';

    protected $description = 'Buat akun admin dengan kata sandi sementara';

    public function handle(): int
    {
        $input = [
            'email' => mb_strtolower(trim($this->argument('email'))),
            'name' => trim((string) $this->ask('Nama admin')),
            'password' => $this->secret('Kata sandi sementara', false),
            'password_confirmation' => $this->secret('Ulangi kata sandi', false),
        ];
        $validator = Validator::make($input, [
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'name' => ['required', 'string', 'max:120'],
            'password' => PasswordBytes::rules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        User::create($validator->validated() + [
            'role' => UserRole::Admin, 'is_active' => true, 'must_change_password' => true,
        ]);
        $this->info('Akun admin dibuat. Ganti kata sandi saat masuk pertama kali.');

        return self::SUCCESS;
    }
}
