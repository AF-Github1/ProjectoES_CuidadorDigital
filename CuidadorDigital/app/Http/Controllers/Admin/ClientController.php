<?php

namespace App\Http\Controllers\Admin;

use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\DashboardStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request, DashboardStats $stats): View
    {
        $search = $request->query('q');
        $sort = $request->query('sort', 'name');
        $dir = $request->query('dir', 'asc');

        $clients = $stats->clientSummaries($search, $sort, $dir, 15);

        return view('admin.clients.index', [
            'clients' => $clients,
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function show(Request $request, Client $client, DashboardStats $stats): View
    {
        $filter = $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'current'], true)) {
            $filter = 'all';
        }

        $usage = $stats->usageByMonth($client, 12);
        $spend = $stats->spendByMonth($client, 12);
        $averages = $stats->averageSpend($client);
        $counts = $stats->statusCounts($client);
        $rentedEquipment = $stats->rentedEquipment($client, $filter, 10);

        $rentals = $client->rentals()
            ->with(['equipment.specification', 'destination'])
            ->orderByDesc('id_record')
            ->get();

        $orders = $client->orders()
            ->with(['rental', 'technicians'])
            ->orderByDesc('id')
            ->get();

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
                    ],
                ],
            ],
            'options' => [
                'scales' => [
                    'y' => [
                        'beginAtZero' => true,
                        'title' => ['display' => true, 'text' => 'Dias-equipamento'],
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

        return view('admin.clients.show', [
            'client' => $client,
            'usage' => $usage,
            'spend' => $spend,
            'averages' => $averages,
            'counts' => $counts,
            'rentedEquipment' => $rentedEquipment,
            'filter' => $filter,
            'rentals' => $rentals,
            'orders' => $orders,
            'usageChartConfig' => $usageChartConfig,
            'spendChartConfig' => $spendChartConfig,
        ]);
    }

    public function edit(Client $client): View
    {
        return view('admin.clients.edit', [
            'client' => $client,
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('client', 'email')->ignore($client->id_user, 'id_user'),
                'unique:admin,email',
            ],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
        ], [
            'email.unique' => 'Este endereço de e-mail já está associado a outra conta.',
            'password.confirmed' => 'A confirmação da palavra-passe não coincide.',
        ], [
            'name' => 'nome',
            'email' => 'e-mail',
            'phone' => 'telefone',
            'address' => 'morada',
            'password' => 'nova palavra-passe',
        ]);

        Rentals::updateClient($client, $validated, $request->user('admin'));

        return redirect()
            ->route('admin.clients.show', $client)
            ->with('success', 'Dados do cliente atualizados e ação registada no histórico.');
    }
}
