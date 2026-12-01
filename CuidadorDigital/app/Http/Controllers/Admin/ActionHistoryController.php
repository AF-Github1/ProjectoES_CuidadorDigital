<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActionHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $adminId = $request->query('admin');
        $from = $request->query('from');
        $until = $request->query('until');
        $q = trim((string) $request->query('q', ''));

        $actions = AdminActionHistory::query()
            ->with('admin')
            ->when(filled($adminId) && ctype_digit((string) $adminId), fn ($query) => $query->where('id_admin', (int) $adminId))
            ->when(filled($from), fn ($query) => $query->whereDate('action_date', '>=', (string) $from))
            ->when(filled($until), fn ($query) => $query->whereDate('action_date', '<=', (string) $until))
            ->when($q !== '', fn ($query) => $query->where('description', 'like', '%'.$q.'%'))
            ->orderByDesc('action_date')
            ->orderByDesc('id_action')
            ->paginate(25)
            ->withQueryString();

        return view('admin.actions.index', [
            'actions' => $actions,
            'admins' => Admin::orderBy('name')->get(['id_admin', 'name', 'permission']),
            'filters' => [
                'admin' => $adminId,
                'from' => $from,
                'until' => $until,
                'q' => $q,
            ],
        ]);
    }
}
