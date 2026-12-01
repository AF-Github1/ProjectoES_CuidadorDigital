<?php

namespace Tests\Feature\UI;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_home_page_with_categories_featured_equipment_and_hero_search_form(): void
    {
        $category = Category::factory()->create(['name' => 'Escavadoras']);
        $warehouse = Location::factory()->warehouse()->create(['name' => 'Armazém Ponta Delgada']);
        $spec = Specification::factory()->create([
            'name' => 'PC-210',
            'brand' => 'Komatsu',
            'time_price' => 320.00,
        ]);
        Equipment::factory()->create([
            'cat_code' => $spec->cat_code,
            'id_category' => $category->id_category,
            'id_location' => $warehouse->id_location,
        ]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Alugueres Construção Civil Lda.');
        $response->assertSee('Escavadoras');
        $response->assertSee('PC-210 Komatsu');
        $response->assertSee('320,00 €');
        $response->assertSee('Pesquisar disponibilidade');
        $response->assertSee('Como funciona');
        $response->assertSee('Precisa de assistência técnica?');
    }
}
