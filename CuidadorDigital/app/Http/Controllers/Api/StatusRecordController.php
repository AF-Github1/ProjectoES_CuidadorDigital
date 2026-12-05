<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StatusRecordResource;
use App\Models\StatusRecord;
use App\Services\AdminActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class StatusRecordController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $records = StatusRecord::with('equipment.specification')
            ->orderByDesc('start_date')
            ->paginate(15);

        return StatusRecordResource::collection($records);
    }

    public function show(StatusRecord $statusRecord): StatusRecordResource
    {
        return new StatusRecordResource($statusRecord->load('equipment.specification'));
    }

    public function store(Request $request): JsonResponse
    {
        $record = StatusRecord::create($this->validateStatusRecord($request));

        $this->logger->log(
            $request->user(),
            "API: Registou indisponibilidade ({$record->status}) para PIN {$record->pin}."
        );

        return (new StatusRecordResource($record->load('equipment.specification')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, StatusRecord $statusRecord): StatusRecordResource
    {
        $statusRecord->update($this->validateStatusRecord($request));

        $this->logger->log(
            $request->user(),
            "API: Atualizou indisponibilidade #{$statusRecord->id_status_record}."
        );

        return new StatusRecordResource($statusRecord->load('equipment.specification'));
    }

    public function destroy(Request $request, StatusRecord $statusRecord): JsonResponse
    {
        $id = $statusRecord->id_status_record;
        $statusRecord->delete();

        $this->logger->log(
            $request->user(),
            "API: Eliminou indisponibilidade #{$id}."
        );

        return response()->json(['message' => 'Registo de indisponibilidade eliminado com sucesso.']);
    }

    private function validateStatusRecord(Request $request): array
    {
        return $request->validate([
            'pin' => ['required', 'integer', Rule::exists('equipment', 'pin')->whereNull('deleted_at')],
            'status' => ['required', 'string', Rule::in(array_keys(StatusRecord::STATUSES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
