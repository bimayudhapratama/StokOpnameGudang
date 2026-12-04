<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('users:reset-admin-password {username}')]
#[Description('Reset an administrator account password')]
class ResetAdminPassword extends Command
{
    public function handle(): int
    {
        $user = User::query()
            ->where('username', $this->argument('username'))
            ->whereHas('role', fn ($query) => $query->where('nama_role', 'Admin'))
            ->first();

        if ($user === null) {
            $this->error('Akun Admin dengan username tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $password = $this->secret('Password baru');
        $passwordConfirmation = $this->secret('Konfirmasi password baru');

        $validator = Validator::make([
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user->update(['password' => $password]);

        $this->info('Password akun Admin berhasil diubah.');

        return self::SUCCESS;
    }
}
