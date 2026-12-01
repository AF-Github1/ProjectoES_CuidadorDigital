<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardStats $stats): View
    {
        $client = $request->user('client');
        $filter = $request->query('filter', 'all');

        if (! in_array($filter, ['all', 'current'], true)) {
            $filter = 'all';
        }

        $usage = $stats->usageByMonth($client, 12);
        $spend = $stats->spendByMonth($client, 12);
        $averages = $stats->averageSpend($client);
        $counts = $stats->statusCounts($client);
        $rentedEquipment = $stats->rentedEquipment($client, $filter, 10);

        $usageChartConfig = [
            'type' => 'line',
            'data' => [
                'labels' => $usage['labels'],
                'datasets' => [
                    [
                        'label' => 'Dias-equipamento alugados',
                        'data' => $usage['equipment_days'],
                        'borderColorToken' => '--color-brand-600',
                        'backgroundColorToken' => '--color-brand-500',
                        'backgroundAlpha' => 0.15,
                        'fill' => true,
                        'tension' => 0.25,
                        'borderWidth' => 2,
                        'yAxisID' => 'y',
                    ],
                    [
                        'label' => 'Alugueres iniciados',
                        'data' => $usage['rentals'],
                        'borderColorToken' => '--color-secondary',
                        'backgroundColorToken' => '--color-secondary',
                        'backgroundAlpha' => 0.08,
                        'fill' => false,
                        'tension' => 0.25,
                        'borderWidth' => 2,
                        'borderDash' => [5, 5],
                        'yAxisID' => 'y1',
                    ],
                ],
            ],
            'options' => [
                'interaction' => ['mode' => 'index', 'intersect' => false],
                'scales' => [
                    'y' => [
                        'type' => 'linear',
                        'position' => 'left',
                        'beginAtZero' => true,
                        'title' => ['display' => true, 'text' => 'Dias-equipamento'],
                    ],
                    'y1' => [
                        'type' => 'linear',
                        'position' => 'right',
                        'beginAtZero' => true,
                        'grid' => ['drawOnChartArea' => false],
                        'ticks' => ['precision' => 0],
                        'title' => ['display' => true, 'text' => 'Alugueres'],
                    ],
                ],
            ],
        ];

        $spendChartConfig = [
            'type' => 'bar',
            'data' => [
                'labels' => $spend['labels'],
                'datasets' => [
                    [
                        'label' => 'Despesa mensal (€)',
                        'data' => $spend['amounts'],
                        'backgroundColorToken' => '--color-brand-500',
                        'backgroundAlpha' => 0.85,
                        'borderColorToken' => '--color-brand-700',
                        'borderWidth' => 1,
                    ],
                ],
            ],
            'options' => [
                'scales' => [
                    'y' => [
                        'beginAtZero' => true,
                        'title' => ['display' => true, 'text' => 'Euros (€)'],
                    ],
                ],
            ],
        ];

        return view('client.dashboard', [
            'client' => $client,
            'usage' => $usage,
            'spend' => $spend,
            'averages' => $averages,
            'counts' => $counts,
            'rentedEquipment' => $rentedEquipment,
            'filter' => $filter,
            'usageChartConfig' => $usageChartConfig,
            'spendChartConfig' => $spendChartConfig,
        ]);
    }
}
