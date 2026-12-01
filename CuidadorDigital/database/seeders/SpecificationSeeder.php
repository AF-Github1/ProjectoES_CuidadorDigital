<?php

namespace Database\Seeders;

use App\Models\Specification;
use Illuminate\Database\Seeder;

class SpecificationSeeder extends Seeder
{
    /**
     * Explicit non-vehicle construction equipment specifications (batteries,
     * power packs, tools, mixers, scaffolding, compactors, and generators)
     * stored using the standard specification/equipment schema.
     *
     * @var list<array{cat_code: int, category: string, name: string, brand: string, weight: float, consumption_type: string, dimension: string, time_price: float, description: string}>
     */
    public const NON_VEHICLE_SPECS = [
        [
            'cat_code' => 9101,
            'category' => 'Baterias e Energia',
            'name' => 'Bateria Portátil Li-Ion 5kWh',
            'brand' => 'Hilti',
            'weight' => 48.00,
            'consumption_type' => 'elétrico',
            'dimension' => '0.6 x 0.4 x 0.5 m',
            'time_price' => 38.00,
            'description' => 'Unidade de bateria industrial recarregável de 5 kWh para alimentação silenciosa de ferramentas e iluminação em obra.',
        ],
        [
            'cat_code' => 9102,
            'category' => 'Baterias e Energia',
            'name' => 'Estação de Energia 10kWh',
            'brand' => 'Atlas Copco',
            'weight' => 95.00,
            'consumption_type' => 'elétrico',
            'dimension' => '0.9 x 0.6 x 0.8 m',
            'time_price' => 65.00,
            'description' => 'Banco de baterias móvel de alta capacidade para estaleiros sem ligação à rede elétrica.',
        ],
        [
            'cat_code' => 9103,
            'category' => 'Baterias e Energia',
            'name' => 'Pack Baterias 36V + Carregador',
            'brand' => 'Makita',
            'weight' => 12.50,
            'consumption_type' => 'elétrico',
            'dimension' => '0.4 x 0.3 x 0.2 m',
            'time_price' => 18.00,
            'description' => 'Conjunto de quatro baterias de alta descarga com carregador rápido duplo para ferramentas portáteis.',
        ],
        [
            'cat_code' => 9104,
            'category' => 'Betoneiras e Ferramentas',
            'name' => 'Betoneira Elétrica 350L',
            'brand' => 'Altrad',
            'weight' => 185.00,
            'consumption_type' => 'elétrico',
            'dimension' => '1.6 x 0.9 x 1.4 m',
            'time_price' => 42.00,
            'description' => 'Betoneira robusta de cuba basculante de 350 litros para produção contínua de argamassa e betão em obra.',
        ],
        [
            'cat_code' => 9105,
            'category' => 'Betoneiras e Ferramentas',
            'name' => 'Martelo Demolidor SDS-Max 18kg',
            'brand' => 'Bosch Professional',
            'weight' => 18.00,
            'consumption_type' => 'elétrico',
            'dimension' => '0.8 x 0.2 x 0.3 m',
            'time_price' => 28.00,
            'description' => 'Martelo demolidor elétrico com sistema antivibração para demolição de betão armado e pavimentos.',
        ],
        [
            'cat_code' => 9106,
            'category' => 'Betoneiras e Ferramentas',
            'name' => 'Cortadora de Pavimento 450mm',
            'brand' => 'Husqvarna',
            'weight' => 98.00,
            'consumption_type' => 'diesel',
            'dimension' => '1.1 x 0.6 x 1.0 m',
            'time_price' => 54.00,
            'description' => 'Serra de corte de pavimento com depósito de água integrado para asfalto e lajes de betão.',
        ],
        [
            'cat_code' => 9107,
            'category' => 'Andaimes e Estruturas',
            'name' => 'Torre de Andaime Alumínio 6m',
            'brand' => 'Layher',
            'weight' => 130.00,
            'consumption_type' => 'manual',
            'dimension' => '2.5 x 1.4 x 6.0 m',
            'time_price' => 32.00,
            'description' => 'Torre modular de andaime em alumínio com rodízios traváveis e guarda-corpos normalizados.',
        ],
        [
            'cat_code' => 9108,
            'category' => 'Andaimes e Estruturas',
            'name' => 'Escoramento Metálico (Lote 20)',
            'brand' => 'PERI',
            'weight' => 240.00,
            'consumption_type' => 'manual',
            'dimension' => '2.2 x 0.8 x 0.8 m',
            'time_price' => 26.00,
            'description' => 'Conjunto de 20 escoras telescópicas galvanizadas ajustáveis entre 2,0 m e 3,6 m para cofragem de lajes.',
        ],
        [
            'cat_code' => 9109,
            'category' => 'Compactadores',
            'name' => 'Placa Compactadora 95kg',
            'brand' => 'Wacker Neuson',
            'weight' => 95.00,
            'consumption_type' => 'diesel',
            'dimension' => '0.9 x 0.5 x 0.9 m',
            'time_price' => 45.00,
            'description' => 'Placa vibratória unidirecional não tripulada para compactação de solos, valas e pavimentos.',
        ],
        [
            'cat_code' => 9110,
            'category' => 'Geradores',
            'name' => 'Gerador Insonorizado 20kVA',
            'brand' => 'Pramac',
            'weight' => 620.00,
            'consumption_type' => 'diesel',
            'dimension' => '1.8 x 0.8 x 1.2 m',
            'time_price' => 115.00,
            'description' => 'Grupo gerador estacionário insonorizado trifásico com regulação automática de tensão para estaleiros.',
        ],
    ];

    public function run(): void
    {
        foreach (self::NON_VEHICLE_SPECS as $spec) {
            Specification::create([
                'cat_code' => $spec['cat_code'],
                'name' => $spec['name'],
                'weight' => $spec['weight'],
                'consumption_type' => $spec['consumption_type'],
                'description' => $spec['description'],
                'brand' => $spec['brand'],
                'dimension' => $spec['dimension'],
                'time_price' => $spec['time_price'],
            ]);
        }

        Specification::factory()->count(25)->create();
    }
}
