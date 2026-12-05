<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\AdminActionLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct( # Instância de log
        private AdminActionLogger $logger,
    ) {}

    public function index(Request $request): View 
    {
        $q = trim((string) $request->query('q', ''));

        $categories = Category::query()
            ->withCount('equipment')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inventory.categories.index', [
            'categories' => $categories,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Indique o nome da categoria.',
        ]);

        $category = Category::create($validated);
        Cache::forget('nav.categories');

        $this->logger->log(
            $request->user('admin'),
            "Criou a categoria \"{$category->name}\" (#{$category->id_category})."
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Categoria \"{$category->name}\" criada com sucesso.");
    }

    public function show(Category $category): View
    {
        $category->load(['equipment.specification', 'equipment.location']);

        return view('admin.inventory.categories.show', [
            'category' => $category,
        ]);
    }

    public function edit(Category $category): View
    {
        return view('admin.inventory.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Indique o nome da categoria.',
        ]);

        $category->update($validated);
        Cache::forget('nav.categories');

        $this->logger->log(
            $request->user('admin'),
            "Atualizou a categoria \"{$category->name}\" (#{$category->id_category})."
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Categoria \"{$category->name}\" atualizada com sucesso.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($category->equipment()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', "Não é possível eliminar a categoria \"{$category->name}\" porque tem equipamentos associados.");
        }

        $name = $category->name;
        $id = $category->id_category;
        $category->delete();
        Cache::forget('nav.categories');

        # Logging para ação de admins
        $this->logger->log( 
            $request->user('admin'),
            "Eliminou a categoria \"{$name}\" (#{$id})."
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Categoria \"{$name}\" eliminada com sucesso.");
    }
}
