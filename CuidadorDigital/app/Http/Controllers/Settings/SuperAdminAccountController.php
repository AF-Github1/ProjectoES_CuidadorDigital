<?php

namespace App\Http\Controllers\Settings;

use App\Enums\NucleusPermission;
use App\Http\Controllers\Controller;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Services\NucleusConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperAdminAccountController extends Controller
{
    public function __construct(
        private readonly NucleusConfigService $configService,
    ) {}

    public function edit(Request $request): View|RedirectResponse
    {
        $nucleus = $this->requireSuperAdminNucleus($request);
        $patient = $nucleus->patient;
        $patientMembership = $patient ? $patient->membershipFor($nucleus) : null;
        $config = NucleusConfig::firstOrCreate(
            ['nucleus_id' => $nucleus->id],
            [
                'notification_interval_minutes' => 10,
                'notification_retries' => 3,
                'device_timeout_minutes' => 30,
            ],
        );

        return view('settings.patient-account', [
            'nucleus' => $nucleus,
            'patient' => $patient,
            'patientMembership' => $patientMembership,
            'config' => $config,
            'currentUser' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $nucleus = $this->requireSuperAdminNucleus($request);
        $patient = $nucleus->patient;

        if ($patient === null) {
            abort(404, 'Utente associado ao núcleo não encontrado.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($patient->id)],
            'phone' => ['required', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($patient->id)],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'conditions' => ['nullable', 'string', 'max:1000'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'patient_permission' => ['nullable', Rule::enum(NucleusPermission::class)],
            'nucleus_name' => ['required', 'string', 'min:2', 'max:100'],
            'notification_interval_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'notification_retries' => ['required', 'integer', 'min:1', 'max:10'],
            'device_timeout_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
        ], [
            'new_password.confirmed' => 'As novas palavras-passe não coincidem.',
        ]);

        DB::transaction(function () use ($nucleus, $patient, $validated, $request): void {
            $patientUpdates = [
                'name' => trim($validated['name']),
                'email' => mb_strtolower(trim($validated['email'])),
                'phone' => trim($validated['phone']),
                'birth_date' => $validated['birth_date'] ?? null,
                'conditions' => $validated['conditions'] ?? null,
            ];

            if (! empty($validated['new_password'])) {
                $patientUpdates['password'] = $validated['new_password'];
            }

            $patient->update($patientUpdates);

            $existingTimeout = $nucleus->config?->device_timeout_minutes ?? 30;

            $this->configService->update($nucleus, [
                'nucleus_name' => trim($validated['nucleus_name']),
                'notification_interval_minutes' => (int) $validated['notification_interval_minutes'],
                'notification_retries' => (int) $validated['notification_retries'],
                'device_timeout_minutes' => (int) ($validated['device_timeout_minutes'] ?? $existingTimeout),
            ]);

            if (! empty($validated['patient_permission']) && $patient->id !== $request->user()->id) {
                $patientMembership = $patient->membershipFor($nucleus);
                if ($patientMembership !== null && ! $patientMembership->is_super_admin) {
                    $patientMembership->forceFill([
                        'permission' => NucleusPermission::from($validated['patient_permission']),
                    ])->save();
                }
            }
        });

        Log::info('super_admin.patient_account_updated', [
            'nucleus_id' => $nucleus->id,
            'patient_id' => $patient->id,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('settings.patient-account.edit')
            ->with('status', 'Conta do utente e configurações do núcleo atualizadas com sucesso.');
    }

    private function requireSuperAdminNucleus(Request $request): Nucleus
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');

        if ($nucleus === null || ! $request->user()->isSuperAdminOf($nucleus)) {
            abort(403, 'Apenas o Super Administrador do núcleo pode gerir a conta do utente.');
        }

        return $nucleus;
    }
}
