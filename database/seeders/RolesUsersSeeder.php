<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolesUsersSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            [
                'name'     => 'Administrador General',
                'email'    => 'administrador@empresa.com',
                'password' => Hash::make('12345678'),
                'role'     => 'administrador',
            ],
            [
                'name'     => 'Técnico de Mantenimiento',
                'email'    => 'tecnico@empresa.com',
                'password' => Hash::make('12345678'),
                'role'     => 'tecnico',
            ],
            [
                'name'     => 'Analista Financiero',
                'email'    => 'analista_financiero@empresa.com',
                'password' => Hash::make('12345678'),
                'role'     => 'analista_financiero',
            ],
            [
                'name'     => 'Supervisor de Mantenimiento',
                'email'    => 'supervisor_mantenimiento@empresa.com',
                'password' => Hash::make('12345678'),
                'role'     => 'supervisor_mantenimiento',
            ],
        ];

        foreach ($usuarios as $u) {
            User::updateOrCreate(['email' => $u['email']], $u);
        }
    }
}
