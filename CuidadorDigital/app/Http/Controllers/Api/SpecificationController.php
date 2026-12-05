<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SpecificationResource;
use App\Models\Specification;
use App\Services\AdminActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SpecificationController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $specifications = Specification::withCount('equipment')
            ->orderBy('name')
            ->paginate(15);

        return SpecificationResource::collection($specifications);
    }

    public function show(Specification $specification): SpecificationResource
    {
        $specification->loadCount('equipment');

        return new SpecificationResource($specification);
    }

    public function store(Request $request): JsonResponse
    {
        $spec = Specification::create($this->validateSpecification($request, true));

        $this->logger->log(
            $request->user(),
            "API: Criou a especificação #{$spec->cat_code} ({$spec->name} {$spec->brand})."
        );

        return (new SpecificationResource($spec))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Specification $specification): SpecificationResource
    {
        $specification->update($this->validateSpecification($request, false));

        $this->logger->log(
            $request->user(),
            "API: Atualizou a especificação #{$specification->cat_code}."
        );

        return new SpecificationResource($specification);
    }

    public function destroy(Request $request, Specification $specification): JsonResponse
    {
        if ($specification->equipment()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Não é possível eliminar a especificação porque existem equipamentos associados.',
            ], 422);
        }

        $code = $specification->cat_code;
        $specification->delete();

        $this->logger->log(
            $request->user(),
            "API: Eliminou a especificação #{$code}."
        );

        return response()->json(['message' => 'Especificação eliminada com sucesso.']);
    }

    private function validateSpecification(Request $request, bool $isCreate): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['required', 'string', 'max:255'],
            'weight' => ['required', 'numeric', 'min:0'],
            'dimension' => ['required', 'string', 'max:255'],
            'consumption_type' => ['required', 'string', 'max:100'],
            'time_price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if ($isCreate) {
            $rules['cat_code'] = ['required', 'integer', 'min:1', 'unique:specification,cat_code'];
        }

        return $request->validate($rules);
    }
}
