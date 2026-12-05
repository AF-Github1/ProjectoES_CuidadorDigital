<?php

namespace Database\Seeders;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Equipment;
use Illuminate\Database\Seeder;

class AdminActionHistorySeeder extends Seeder
{
    public function run(): void
    {
        $admins = Admin::all();
        if ($admins->isEmpty()) {
            return;
        }

        $fullAdmins = $admins->filter(fn (Admin $a): bool => $a->permission === AdminPermission::Full)->values();
        $partialAdmins = $admins->filter(fn (Admin $a): bool => $a->permission === AdminPermission::Partial)->values();
        $readOnlyAdmins = $admins->filter(fn (Admin $a): bool => $a->permission === AdminPermission::ReadOnly)->values();

        $discardedUnits = Equipment::onlyTrashed()->get();
        $today = now();

        // 1. Log authentic retirement entries matching discarded units' actual deleted_at timestamps
        foreach ($discardedUnits as $unit) {
            $actor = $partialAdmins->isNotEmpty() ? $partialAdmins->random() : $admins->random();
            AdminActionHistory::create([
                'id_admin' => $actor->id_admin,
                'description' => "Descartou o equipamento PIN {$unit->pin} (histórico preservado).",
                'action_date' => $unit->deleted_at ?? $today->copy()->subMonths(2),
            ]);
        }

        // 2. Seed ~180 role-realistic operational logs distributed across 5 years (Pareto admin activity)
        //    - Partial admins handle ~55% of day-to-day operational work
        //    - Full admins handle ~35% (including overrides, client edits, admin management, outlier batch audits)
        //    - Read-only admin handles ~10% (sessions & audit exports only)
        $partialActions = [
            'Registou entrega de equipamento e ativou aluguer.',
            'Registou devolução de aluguer e libertou equipamento.',
            'Atribuiu técnicos a pedido de assistência técnica.',
            'Aprovou pedido de prolongamento de aluguer.',
            'Atualizou ficha de equipamento no catálogo.',
            'Registou indisponibilidade de manutenção periódica.',
            'Assumiu ticket de alerta na fila operacional.',
        ];

        $fullActions = [
            'Forçou atualização de contrato de aluguer (motivo: ajuste de obra acordado com cliente).',
            'Atualizou dados fiscais e de contacto de empresa cliente.',
            'Reviu permissões de conta de administrador.',
            'Cancelou aluguer após confirmação de desistência de obra.',
            'Validou fecho financeiro mensal e conciliação de faturas.',
            'Aprovou reestruturação de parque de maquinaria pesada.',
        ];

        $outlierFullActions = [
            'AUDITORIA ANUAL: Recontagem geral de inventário e validação de 90+ PINs em armazém.',
            'INTERVENÇÃO EXCEPCIONAL: Reagendamento em massa de 6 contratos devido a tempestade atlântica.',
            'OVERRIDE CONTRATUAL: Ajuste extraordinário de tarifa em megaprojeto de infraestruturas.',
        ];

        $readOnlyActions = [
            'Iniciou sessão no painel de administração.',
            'Consultou relatório de indicadores e histórico de ações.',
        ];

        $seasonalWeights = [1 => 6, 2 => 7, 3 => 8, 4 => 10, 5 => 12, 6 => 13, 7 => 14, 8 => 13, 9 => 13, 10 => 11, 11 => 8, 12 => 5];
        $monthPool = [];
        foreach ($seasonalWeights as $m => $w) {
            for ($k = 0; $k < $w; $k++) {
                $monthPool[] = $m;
            }
        }

        for ($i = 0; $i < 180; $i++) {
            $yearsAgo = random_int(0, 4);
            $month = $monthPool[array_rand($monthPool)];
            $candidateDate = $today->copy()->subYears($yearsAgo)->setMonth($month)->setDay(random_int(1, 28))
                ->setHour(random_int(8, 18))
                ->setMinute(random_int(0, 59));

            if ($candidateDate->greaterThan($today)) {
                $candidateDate = $today->copy()->subDays(random_int(1, 45));
            }

            $roleRoll = random_int(1, 100);
            if ($roleRoll <= 55 && $partialAdmins->isNotEmpty()) {
                // Skew slightly toward primary partial admin (partial@partial.com)
                $actor = (random_int(1, 100) <= 65) ? $partialAdmins->first() : $partialAdmins->random();
                $description = $partialActions[array_rand($partialActions)];
            } elseif ($roleRoll <= 90 && $fullAdmins->isNotEmpty()) {
                $actor = (random_int(1, 100) <= 70) ? $fullAdmins->first() : $fullAdmins->random();
                // ~10% clear outlier administrative events
                $description = random_int(1, 100) <= 12
                    ? $outlierFullActions[array_rand($outlierFullActions)]
                    : $fullActions[array_rand($fullActions)];
            } else {
                $actor = $readOnlyAdmins->isNotEmpty() ? $readOnlyAdmins->random() : $admins->random();
                $description = $readOnlyActions[array_rand($readOnlyActions)];
            }

            AdminActionHistory::create([
                'id_admin' => $actor->id_admin,
                'description' => $description,
                'action_date' => $candidateDate,
            ]);
        }
    }
}
