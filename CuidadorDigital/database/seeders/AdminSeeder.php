<?php

namespace Database\Seeders;

use App\Enums\AdminPermission;
use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Fixed memorable demo accounts (password: 'password')
        Admin::updateOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Administrador Principal',
                'password' => 'password',
                'permission' => AdminPermission::Full->value,
            ]
        );

        Admin::updateOrCreate(
            ['email' => 'partial@partial.com'],
            [
                'name' => 'Gestor Operacional',
                'password' => 'password',
                'permission' => AdminPermission::Partial->value,
            ]
        );

        Admin::updateOrCreate(
            ['email' => 'readonly@readonly.com'],
            [
                'name' => 'Auditor de Leitura',
                'password' => 'password',
                'permission' => AdminPermission::ReadOnly->value,
            ]
        );

        // Additional realistic team members for operational & audit log variety
        Admin::updateOrCreate(
            ['email' => 'sofia.pacheco@alugueres-acores.pt'],
            [
                'name' => 'Sofia Pacheco (Coordenação Frota)',
                'password' => 'password',
                'permission' => AdminPermission::Partial->value,
            ]
        );

        Admin::updateOrCreate(
            ['email' => 'miguel.arruda@alugueres-acores.pt'],
            [
                'name' => 'Miguel Arruda (Direção Técnica)',
                'password' => 'password',
                'permission' => AdminPermission::Full->value,
            ]
        );
    }
}
