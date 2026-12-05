<section aria-labelledby="equipment-history-heading" class="space-y-6">
    <div class="border-l-4 border-brand-500 pl-4">
        <h2 id="equipment-history-heading" class="font-display text-xl font-bold text-ink">
            Histórico do equipamento
        </h2>
        <p class="text-xs text-ink-muted">
            Informação reservada à administração (alugueres e registos de estado).
        </p>
    </div>

    <div>
        <h3 class="mb-3 font-display text-base font-bold text-ink">
            Alugueres ({{ $rentalHistory->count() }})
        </h3>

        @if ($rentalHistory->isNotEmpty())
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">#</th>
                        <th scope="col" class="px-4 py-3">Cliente</th>
                        <th scope="col" class="px-4 py-3">Período</th>
                        <th scope="col" class="px-4 py-3">Devolução</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3 text-right">Valor</th>
                    </tr>
                </x-slot:head>

                @foreach ($rentalHistory as $rental)
                    <tr class="hover:bg-accent-50">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-ink">
                            <a href="{{ route('admin.rentals.show', $rental) }}" class="text-brand-700 hover:underline">
                                #{{ $rental->id_record }}
                            </a>
                        </td>
                        <td class="px-4 py-3 font-medium text-ink">
                            @if ($rental->client)
                                <a href="{{ route('admin.clients.show', $rental->client) }}" class="font-semibold text-brand-700 hover:underline">
                                    {{ $rental->client->name }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                            {{ $rental->rental_date?->format('d/m/Y') }} → {{ $rental->max_return_date?->format('d/m/Y') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                            {{ $rental->return_date?->format('d/m/Y') ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <x-badge :status="$rental->order_status" />
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink">
                            @if ($rental->price !== null)
                                <x-price :amount="$rental->price" />
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @else
            <div class="card p-5 text-sm text-ink-muted">
                Sem alugueres registados para este equipamento.
            </div>
        @endif
    </div>

    <div>
        <h3 class="mb-3 font-display text-base font-bold text-ink">
            Registos de estado / indisponibilidade ({{ $statusHistory->count() }})
        </h3>

        @if ($statusHistory->isNotEmpty())
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Início</th>
                        <th scope="col" class="px-4 py-3">Fim</th>
                        <th scope="col" class="px-4 py-3">Motivo</th>
                    </tr>
                </x-slot:head>

                @foreach ($statusHistory as $record)
                    <tr class="hover:bg-accent-50">
                        <td class="whitespace-nowrap px-4 py-3">
                            <x-badge status="maintenance" :label="\App\Models\StatusRecord::STATUSES[$record->status] ?? ucfirst($record->status)" />
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-ink">
                            {{ $record->start_date?->format('d/m/Y H:i') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                            {{ $record->end_date?->format('d/m/Y H:i') ?? 'Em curso' }}
                        </td>
                        <td class="max-w-md break-words px-4 py-3 text-xs text-ink-muted">
                            {{ $record->reason ?? '—' }}
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @else
            <div class="card p-5 text-sm text-ink-muted">
                Sem registos de estado ou manutenção para este equipamento.
            </div>
        @endif
    </div>
</section>
