<?php

namespace Database\Seeders;

use App\Enums\AdminPermission;
use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::factory()->full()->create([
            'name' => 'Administrador Principal',
            'email' => 'admin@demo.pt',
            'permission' => AdminPermission::Full->value,
        ]);

        Admin::factory()->partial()->create([
            'name' => 'Gestor Operacional',
            'email' => 'gestor@demo.pt',
            'permission' => AdminPermission::Partial->value,
        ]);

        Admin::factory()->readOnly()->create([
            'name' => 'Auditor de Leitura',
            'email' => 'leitura@demo.pt',
            'permission' => AdminPermission::ReadOnly->value,
        ]);
    }
}
