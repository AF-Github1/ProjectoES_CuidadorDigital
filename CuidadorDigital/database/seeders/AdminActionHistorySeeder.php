<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use Illuminate\Database\Seeder;

class AdminActionHistorySeeder extends Seeder
{
    public function run(): void
    {
        $admins = Admin::all();
        if ($admins->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 30; $i++) {
            AdminActionHistory::factory()->create([
                'id_admin' => $admins[$i % $admins->count()]->id_admin,
            ]);
        }
    }
}
