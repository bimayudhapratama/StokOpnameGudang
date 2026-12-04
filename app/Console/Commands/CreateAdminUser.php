<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('users:create-admin {username?}')]
#[Description('Create the first administrator account')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        if (User::query()->whereHas('role', fn ($query) => $query->where('nama_role', 'Admin'))->exists()) {
            $this->error('Akun Admin sudah tersedia.');

            return self::FAILURE;
        }

        $username = $this->argument('username') ?? $this->ask('Username admin');
        $password = $this->secret('Password admin');
        $passwordConfirmation = $this->secret('Konfirmasi password');

        $validator = Validator::make([
            'username' => $username,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'username' => ['required', 'string', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = Role::query()->firstOrCreate(['nama_role' => 'Admin']);

        User::query()->create([
            'username' => $username,
            'name' => $username,
            'password' => $password,
            'id_role' => $role->id_role,
        ]);

        $this->info('Akun Admin berhasil dibuat.');

        return self::SUCCESS;
    }
}
