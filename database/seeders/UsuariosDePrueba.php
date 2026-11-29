<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UsuariosDePrueba extends Seeder
{
    public const DEFAULT_PASSWORD = 'Panecito123';

    public function run(): void
    {
        $this->firstOrCreateUser('admin@aduanasim.com', 'Administrador Global', 'admin');
        $this->firstOrCreateUser('agente01@aduanasim.com', 'Agente 01', 'agente');
        $this->firstOrCreateUser('agente02@aduanasim.com', 'Agente 02', 'agente');
    }

    private function firstOrCreateUser(string $email, string $name, string $role): void
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make(self::DEFAULT_PASSWORD),
                'rol' => $role,
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );

        if ($user->rol !== $role) {
            throw new RuntimeException("El correo {$email} ya existe con un rol diferente al esperado.");
        }
    }
}
