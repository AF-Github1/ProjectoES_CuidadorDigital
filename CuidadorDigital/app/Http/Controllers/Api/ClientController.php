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
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'))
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

        $id = $client->id_user;
        $name = $client->name;
        $client->delete();

        $this->logger->log(
            $request->user(),
            "API: Eliminou o cliente \"{$name}\" (#{$id})."
        );

        return response()->json(['message' => 'Cliente eliminado com sucesso.']);
    }
}
