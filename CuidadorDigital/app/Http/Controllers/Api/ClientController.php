<?php

namespace App\Http\Controllers\Api;

use App\Enums\RentalStatus;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Services\AdminActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ClientController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $q = trim((string) $request->query('q', ''));

        $clients = Client::query()
            ->withCount('rentals')
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(fn ($sub) => $sub
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return ClientResource::collection($clients);
    }

    public function show(Client $client): ClientResource
    {
        $client->loadCount('rentals');

        return new ClientResource($client);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:client,email', 'unique:admin,email'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $client = Client::create($validated);

        $this->logger->log(
            $request->user(),
            "API: Criou o cliente \"{$client->name}\" (#{$client->id_user})."
        );

        return (new ClientResource($client))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Client $client): ClientResource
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
        ]);

        $updated = Rentals::updateClient($client, $validated, $request->user());

        return new ClientResource($updated);
    }

    public function destroy(Request $request, Client $client): JsonResponse
    {
        $hasNonTerminal = $client->rentals()
            ->whereIn('order_status', [
                RentalStatus::PendingPayment->value,
                RentalStatus::Reserved->value,
                RentalStatus::Active->value,
            ])
            ->exists();

        if ($hasNonTerminal) {
            return response()->json([
                'message' => 'Não é possível eliminar o cliente porque tem alugueres ativos, reservados ou pendentes.',
            ], 422);
        }

        $hasFinancialHistory = $client->rentals()
            ->where('order_status', RentalStatus::Returned->value)
            ->exists() || $client->payments()->exists();

        if ($hasFinancialHistory) {
            return response()->json([
                'message' => 'Não é possível eliminar o cliente porque possui histórico de alugueres concluídos ou pagamentos registados.',
            ], 422);
        }

        $id = $client->id_user;
        $name = $client->name;
        DB::transaction(function () use ($client): void {
            $client->worksites()->delete();
            $client->delete();
        });

        $this->logger->log(
            $request->user(),
            "API: Eliminou o cliente \"{$name}\" (#{$id})."
        );

        return response()->json(['message' => 'Cliente eliminado com sucesso.']);
    }
}
