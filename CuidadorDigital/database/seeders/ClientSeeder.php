<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Location;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    /**
     * Realistic invented Portuguese/Azorean construction companies grouped by
     * Pareto demand tier (mega = top ~10% outliers, core = repeat builders,
     * regular = occasional contractors, dormant = rare ~10% low-activity outliers).
     * Emails represent individual company contacts handling rental contracts.
     *
     * @var list<array{name: string, email: string, phone: string, address: string, worksites: int}>
     */
    private const COMPANIES = [
        // Tier 1 — Mega-contractors (~10% high-volume outliers)
        [
            'name' => 'Construtora Atlântica — Engenharia S.A.',
            'email' => 'r.medeiros@construtoraatlantica.pt',
            'phone' => '296281400',
            'address' => 'Zona Industrial de Ponta Delgada, Lote 14, Ponta Delgada',
            'worksites' => 5,
        ],
        [
            'name' => 'Micaelense Infraestruturas & Estradas S.A.',
            'email' => 'm.sousa@micaelense-infra.pt',
            'phone' => '296304910',
            'address' => 'Avenida do Mar, 118, Ribeira Grande',
            'worksites' => 5,
        ],
        [
            'name' => 'Obras Públicas dos Açores — Grupo OPA S.A.',
            'email' => 'c.pimentel@grupo-opa.pt',
            'phone' => '296209150',
            'address' => 'Rua da Pranchinha, 45, Ponta Delgada',
            'worksites' => 4,
        ],

        // Tier 2 — Core repeat construction companies
        [
            'name' => 'Betão Insular — Estruturas & Cofragens Lda.',
            'email' => 'h.tavares@betaoinsular.pt',
            'phone' => '296472310',
            'address' => 'Parque Empresarial da Lagoa, Pavilhão 7, Lagoa',
            'worksites' => 3,
        ],
        [
            'name' => 'Terraplanagens do Nordeste Lda.',
            'email' => 'a.raposo@terraplanagensnordeste.pt',
            'phone' => '296488120',
            'address' => 'Estrada Regional n.º 1, 22, Nordeste',
            'worksites' => 3,
        ],
        [
            'name' => 'Fundações & Escavações do Vale Lda.',
            'email' => 'p.camara@fundacoesdovale.pt',
            'phone' => '296584200',
            'address' => 'Rua de São Pedro, 88, Vila Franca do Campo',
            'worksites' => 3,
        ],
        [
            'name' => 'Pavimentos & Asfaltos Insulares Lda.',
            'email' => 'l.cabral@pavimentosinsulares.pt',
            'phone' => '296629450',
            'address' => 'Parque Industrial de Rabo de Peixe, Lote 3, Ribeira Grande',
            'worksites' => 3,
        ],
        [
            'name' => 'Edificações Vulcão — Construção Civil Lda.',
            'email' => 't.costa@edificacoesvulcao.pt',
            'phone' => '296381700',
            'address' => 'Rua do Contador, 34, Ponta Delgada',
            'worksites' => 2,
        ],

        // Tier 3 — Regular / seasonal regional contractors
        [
            'name' => 'Serralharia & Montagens Metálicas Pico Verde Lda.',
            'email' => 'd.oliveira@picoverde-metal.pt',
            'phone' => '296712040',
            'address' => 'Rua da Indústria, 9, Capelas',
            'worksites' => 2,
        ],
        [
            'name' => 'Reabilitação Urbana Açoriana Lda.',
            'email' => 's.pereira@reabilitacaoacoriana.pt',
            'phone' => '296285310',
            'address' => 'Rua dos Mercadores, 52, Ponta Delgada',
            'worksites' => 2,
        ],
        [
            'name' => 'Energia & Redes Elétricas Insulares Lda.',
            'email' => 'j.regos@energiaredes.pt',
            'phone' => '296441920',
            'address' => 'Avenida D. João III, 29, Ponta Delgada',
            'worksites' => 2,
        ],
        [
            'name' => 'Pedreiras & Agregados de São Miguel Lda.',
            'email' => 'n.botelho@pedreirassm.pt',
            'phone' => '296915600',
            'address' => 'Caminho da Pedreira, 4, Arrifes',
            'worksites' => 2,
        ],
        [
            'name' => 'Demolições & Reciclagem de Obra Lda.',
            'email' => 'f.correia@demolicoesobra.pt',
            'phone' => '296554180',
            'address' => 'Zona Industrial das Furnas, Lote 2, Povoação',
            'worksites' => 2,
        ],
        [
            'name' => 'Canalizações & Saneamento Atlântico Lda.',
            'email' => 'v.martins@saneamentoatlantico.pt',
            'phone' => '296332190',
            'address' => 'Rua da Misericórdia, 17, Lagoa',
            'worksites' => 2,
        ],
        [
            'name' => 'Coberturas & Impermeabilizações Brisa Lda.',
            'email' => 'e.melo@coberturasbrisa.pt',
            'phone' => '296741880',
            'address' => 'Estrada da Caloura, 61, Água de Pau',
            'worksites' => 1,
        ],
        [
            'name' => 'Carpintaria Estrutural & Cofragens Silva Lda.',
            'email' => 'g.silva@cofragenssilva.pt',
            'phone' => '296821330',
            'address' => 'Rua Direita, 105, Fajã de Baixo',
            'worksites' => 1,
        ],
        [
            'name' => 'Hidráulica & Regas Agrícolas dos Açores Lda.',
            'email' => 'b.farias@hidraulicaacores.pt',
            'phone' => '296492710',
            'address' => 'Rua do Outeiro, 11, Bretanha',
            'worksites' => 1,
        ],
        [
            'name' => 'Estruturas Pré-Fabricadas Horizonte Lda.',
            'email' => 'i.vieira@prefabricadoshorizonte.pt',
            'phone' => '296298440',
            'address' => 'Parque Empresarial de São Gonçalo, Lote 9, Ponta Delgada',
            'worksites' => 2,
        ],
        [
            'name' => 'Jardins & Arranjos Exteriores Basalto Lda.',
            'email' => 'k.almeida@basaltoexteriores.pt',
            'phone' => '296671250',
            'address' => 'Rua da Relva, 33, Relva',
            'worksites' => 1,
        ],
        [
            'name' => 'Climatização & Instalações Técnicas Sul Lda.',
            'email' => 'o.ribeiro@climasul-acores.pt',
            'phone' => '296311980',
            'address' => 'Avenida Roberto Ivens, 14, Ponta Delgada',
            'worksites' => 1,
        ],
        [
            'name' => 'Obras Marítimas & Cais Insular Lda.',
            'email' => 'p.fonseca@caisinsular.pt',
            'phone' => '296205880',
            'address' => 'Cais Comercial, Armazém 6, Ponta Delgada',
            'worksites' => 2,
        ],
        [
            'name' => 'Alvenarias & Revestimentos Costa Norte Lda.',
            'email' => 'r.teixeira@alvenariascostanorte.pt',
            'phone' => '296476120',
            'address' => 'Rua da Matriz, 40, Ribeira Grande',
            'worksites' => 1,
        ],
        [
            'name' => 'Sinalização & Mobiliário Urbano Ilha Verde Lda.',
            'email' => 'm.dias@ilhaverde-urbano.pt',
            'phone' => '296511470',
            'address' => 'Rua de Santa Clara, 28, Ponta Delgada',
            'worksites' => 1,
        ],
        [
            'name' => 'Restauros & Património Edificado Açores Lda.',
            'email' => 'a.machado@patrimonioacores.pt',
            'phone' => '296289010',
            'address' => 'Largo da Matriz, 19, Vila Franca do Campo',
            'worksites' => 1,
        ],
        [
            'name' => 'Logística & Movimentação de Cargas Estrela Lda.',
            'email' => 'n.amaral@cargasestrela.pt',
            'phone' => '296643900',
            'address' => 'Zona Industrial da Valados, Lote 5, Ponta Delgada',
            'worksites' => 2,
        ],
        [
            'name' => 'Geotecnia & Sondagens Cratera Lda.',
            'email' => 'j.cordeiro@geotecniacratera.pt',
            'phone' => '296754220',
            'address' => 'Rua dos Fenais, 77, Fenais da Luz',
            'worksites' => 1,
        ],

        // Tier 4 — Very low-frequency / one-off outliers (~10% dormant accounts)
        [
            'name' => 'Oficina & Estruturas Rurais da Povoação Lda.',
            'email' => 'm.pacheco@estruturaspovoacao.pt',
            'phone' => '296550112',
            'address' => 'Lomba do Cavaleiro, 8, Povoação',
            'worksites' => 1,
        ],
        [
            'name' => 'Micro-Obras & Manutenção Predial Maré Alta Lda.',
            'email' => 'c.bento@marealta-obras.pt',
            'phone' => '296391045',
            'address' => 'Rua do Laureano, 12, São Roque',
            'worksites' => 1,
        ],
        [
            'name' => 'Montagens Temporárias & Eventos Atlântico Lda.',
            'email' => 's.nunes@eventosatlantico.pt',
            'phone' => '296240778',
            'address' => 'Avenida Marginal, 5, Ponta Delgada',
            'worksites' => 1,
        ],
    ];

    public function run(): void
    {
        // Demo client account (Tier 2 core repeat company; password: 'password')
        $demoClient = Client::updateOrCreate(
            ['email' => 'client@client.com'],
            [
                'name' => 'João Mendes Construções, Lda.',
                'password' => 'password',
                'phone' => '961234567',
                'address' => 'Avenida Infante Dom Henrique, 71, Ponta Delgada',
            ]
        );

        if ($demoClient->worksites()->count() === 0) {
            Location::factory()->worksite($demoClient)->count(3)->create();
        }

        foreach (self::COMPANIES as $company) {
            $client = Client::updateOrCreate(
                ['email' => $company['email']],
                [
                    'name' => $company['name'],
                    'password' => 'password',
                    'phone' => $company['phone'],
                    'address' => $company['address'],
                ]
            );

            if ($client->worksites()->count() === 0) {
                Location::factory()
                    ->worksite($client)
                    ->count($company['worksites'])
                    ->create();
            }
        }
    }
}
