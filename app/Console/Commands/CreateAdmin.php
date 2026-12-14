<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('helpdesk:create-admin')]
#[Description('Buat akun admin pertama (aplikasi tidak punya pendaftaran mandiri)')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $data = [
            'name' => text('Nama lengkap', required: true),
            'email' => text('Email', required: true),
            'password' => password('Kata sandi (min. 8 karakter, huruf dan angka)', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([...$data, 'role' => Role::Admin, 'department' => 'IT', 'is_active' => true]);

        $this->info("Admin {$data['email']} berhasil dibuat. Silakan login.");

        return self::SUCCESS;
    }
}
