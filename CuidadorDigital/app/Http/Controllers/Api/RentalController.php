<?php

namespace App\Http\Controllers\Api;

use App\Enums\RentalStatus;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExtensionRequest;
use App\Http\Requests\PaymentRequest;
use App\Http\Requests\SupportRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\RentalResource;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Location;
use App\Models\RentalRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RentalController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = RentalRecord::query()
            ->with(['client', 'equipment.specification', 'destination'])
            ->orderByDesc('id_record');

        if ($user instanceof Client) {
            $query->where('id_user', $user->id_user);
            if (filled($request->query('status')) && RentalStatus::tryFrom((string) $request->query('status')) !== null) {
                $query->where('order_status', (string) $request->query('status'));
            }
        } elseif ($user instanceof Admin) {
            if (filled($request->query('status')) && RentalStatus::tryFrom((string) $request->query('status')) !== null) {
                $query->where('order_status', (string) $request->query('status'));
            }
            if (filled($request->query('client')) && ctype_digit((string) $request->query('client'))) {
                $query->where('id_user', (int) $request->query('client'));
            }
            if ($request->boolean('overdue')) {
                $query->where('order_status', RentalStatus::Active->value)
                    ->whereDate('max_return_date', '<', today()->toDateString());
            }
            if (filled($request->query('pin')) && ctype_digit((string) $request->query('pin'))) {
                $query->whereHas('equipment', fn ($q) => $q->where('equipment.pin', (int) $request->query('pin')));
            }
        }

        return RentalResource::collection($query->paginate(15)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $client = $request->user();

        $validated = $request->validate([
            'pins' => ['required', 'array', 'min:1'],
            'pins.*' => ['required', 'integer', Rule::exists('equipment', 'pin')->whereNull('deleted_at')],
            'from' => ['required', 'date', 'after_or_equal:today'],
            'until' => ['required', 'date', 'after_or_equal:from'],
            'id_location' => [
                'nullable',
                'integer',
                Rule::exists('location', 'id_location')
                    ->where('id_user', $client?->id_user)
                    ->where('type', 'worksite'),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $destination = ! empty($validated['id_location'])
            ? Location::find($validated['id_location'])
            : null;

        $rental = Rentals::create(
            client: $client,
            pins: array_map('intval', $validated['pins']),
            from: (string) $validated['from'],
            until: (string) $validated['until'],
            destination: $destination,
            description: $validated['description'] ?? null,
        );

        $rental->load(['client', 'equipment.specification', 'destination']);

        return (new RentalResource($rental))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, RentalRecord $rental): RentalResource
    {
        Gate::forUser($request->user())->authorize('view', $rental);

        $rental->load(['client', 'equipment.specification', 'equipment.category', 'equipment.location', 'destination', 'payments', 'orders.technicians']);

        return new RentalResource($rental);
    }

    public function update(Request $request, RentalRecord $rental): RentalResource
    {
        $admin = $request->user();
        $statuses = array_map(fn (RentalStatus $s) => $s->value, RentalStatus::cases());

        $validated = $request->validate([
            'rental_date' => ['required', 'date'],
            'max_return_date' => ['required', 'date', 'after_or_equal:rental_date'],
            'return_date' => ['nullable', 'date'],
            'price' => ['required', 'numeric', 'min:0'],
            'order_status' => ['required', 'string', Rule::in($statuses)],
            'description' => ['nullable', 'string', 'max:1000'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $reason = (string) $validated['reason'];
        unset($validated['reason']);

        $updated = Rentals::forceUpdate($rental, $validated, $reason, $admin);
        $updated->load(['client', 'equipment.specification', 'destination']);

        return new RentalResource($updated);
    }

    public function destroy(Request $request, RentalRecord $rental): RentalResource
    {
        $user = $request->user();
        Gate::forUser($user)->authorize('cancel', $rental);

        $cancelled = Rentals::cancel($rental, $user instanceof Admin ? $user : null);
        $cancelled->load(['client', 'equipment.specification', 'destination']);

        return new RentalResource($cancelled);
    }

    public function pay(PaymentRequest $request, RentalRecord $rental): JsonResponse
    {
        Gate::forUser($request->user())->authorize('view', $rental);

        $payment = Rentals::pay($rental, $request->toPaymentData());

        return response()->json([
            'payment' => new PaymentResource($payment),
            'rental' => new RentalResource($rental->fresh(['client', 'equipment.specification', 'destination', 'payments'])),
        ]);
    }

    public function return(Request $request, RentalRecord $rental): RentalResource
    {
        $user = $request->user();

        if ($user instanceof Admin) {
            Gate::forUser($user)->authorize('admin.process-rentals');
            if ($rental->isClaimedByOther($user) && ! $user->isFull()) {
                abort(403, 'Este aluguer em atraso está a ser tratado por outro administrador.');
            }
        } else {
            Gate::forUser($user)->authorize('return', $rental);
        }

        $validated = $request->validate([
            'return_date' => ['nullable', 'date', 'after_or_equal:'.$rental->rental_date->toDateString()],
        ]);

        $date = ! empty($validated['return_date']) ? (string) $validated['return_date'] : today();
        $returned = Rentals::return($rental, $date, $user instanceof Admin ? $user : null);

        return new RentalResource($returned->load(['client', 'equipment.specification', 'destination']));
    }

    public function extend(ExtensionRequest $request, RentalRecord $rental): JsonResponse
    {
        $order = Rentals::extend(
            $rental,
            $request->string('new_until')->toString(),
            $request->toPaymentData()
        );

        return response()->json([
            'order' => new OrderResource($order),
            'rental' => new RentalResource($rental->fresh(['client', 'equipment.specification', 'destination', 'payments', 'orders'])),
        ]);
    }

    public function support(SupportRequest $request, RentalRecord $rental): JsonResponse
    {
        if (! in_array($rental->order_status, [RentalStatus::Reserved, RentalStatus::Active], true)) {
            return response()->json([
                'message' => 'Só é possível pedir assistência técnica para alugueres reservados ou ativos.',
            ], 422);
        }

        $order = Rentals::requestSupport(
            rental: $rental,
            description: $request->string('description')->toString(),
            technicians: $request->integer('technicians_requested'),
            supportType: $request->string('support_type')->toString(),
        );

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }
}
