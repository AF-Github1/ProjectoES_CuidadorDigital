<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\AdminActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $categories = Category::withCount('equipment')
            ->orderBy('name')
            ->paginate(15);

        return CategoryResource::collection($categories);
    }

    public function show(Category $category): CategoryResource
    {
        $category->loadCount('equipment');

        return new CategoryResource($category);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category = Category::create($validated);
        Cache::forget('nav.categories');

        $this->logger->log(
            $request->user(),
            "API: Criou a categoria \"{$category->name}\" (#{$category->id_category})."
        );

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Category $category): CategoryResource
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category->update($validated);
        Cache::forget('nav.categories');

        $this->logger->log(
            $request->user(),
            "API: Atualizou a categoria \"{$category->name}\" (#{$category->id_category})."
        );

        return new CategoryResource($category);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        if ($category->equipment()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Não é possível eliminar a categoria porque existem equipamentos associados.',
            ], 422);
        }

        $name = $category->name;
        $id = $category->id_category;
        $category->delete();
        Cache::forget('nav.categories');

        $this->logger->log(
            $request->user(),
            "API: Eliminou a categoria \"{$name}\" (#{$id})."
        );

        return response()->json(['message' => 'Categoria eliminada com sucesso.']);
    }
}
