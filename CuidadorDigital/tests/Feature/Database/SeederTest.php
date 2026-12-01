<?php

namespace Tests\Feature\Database;

use App\Enums\AdminPermission;
use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Category;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Models\StatusRecord;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_demo_accounts_and_realistic_dataset(): void
    {
        $this->seed();

        // Fixed demo accounts with password 'password'
        $demoClient = Client::where('email', 'cliente@demo.pt')->first();
        $fullAdmin = Admin::where('email', 'admin@demo.pt')->first();
        $partialAdmin = Admin::where('email', 'gestor@demo.pt')->first();
        $readOnlyAdmin = Admin::where('email', 'leitura@demo.pt')->first();

        $this->assertNotNull($demoClient);
        $this->assertNotNull($fullAdmin);
        $this->assertNotNull($partialAdmin);
        $this->assertNotNull($readOnlyAdmin);

        $this->assertTrue(Hash::check('password', $demoClient->password));
        $this->assertTrue(Hash::check('password', $fullAdmin->password));
        $this->assertSame(AdminPermission::Full, $fullAdmin->permission);
        $this->assertSame(AdminPermission::Partial, $partialAdmin->permission);
        $this->assertSame(AdminPermission::ReadOnly, $readOnlyAdmin->permission);

        // Minimum counts
        $this->assertGreaterThanOrEqual(8, Technician::count());
        $this->assertGreaterThanOrEqual(4, Location::warehouses()->count());
        $this->assertGreaterThanOrEqual(10, Category::count());
        $this->assertTrue(Category::where('name', 'Plataformas elevador')->exists());
        $this->assertFalse(Category::where('name', 'Plataformas elevatórias')->exists());
        $this->assertTrue(Category::where('name', 'Baterias e Energia')->exists());
        $this->assertTrue(Category::where('name', 'Betoneiras e Ferramentas')->exists());
        $this->assertTrue(Category::where('name', 'Andaimes e Estruturas')->exists());
        $this->assertGreaterThanOrEqual(30, Specification::count());
        $this->assertGreaterThanOrEqual(80, Equipment::count());
        $this->assertGreaterThanOrEqual(10, StatusRecord::count());
        $this->assertGreaterThanOrEqual(20, Client::count());
        $this->assertGreaterThanOrEqual(10, Order::count());
        $this->assertGreaterThanOrEqual(30, AdminActionHistory::count());

        // Demo client has >= 10 rentals across >= 8 distinct months
        $demoRentals = $demoClient->rentals()->get();
        $this->assertGreaterThanOrEqual(10, $demoRentals->count());
        $distinctMonths = $demoRentals
            ->map(fn (RentalRecord $r) => $r->rental_date->format('Y-m'))
            ->unique();
        $this->assertGreaterThanOrEqual(8, $distinctMonths->count());

        // Every reserved, active, and returned rental has at least one payment
        $paidRentalsWithoutPayment = RentalRecord::whereIn('order_status', [
            RentalStatus::Reserved->value,
            RentalStatus::Active->value,
            RentalStatus::Returned->value,
        ])->doesntHave('payments')->count();

        $this->assertSame(0, $paidRentalsWithoutPayment);

        // Tinker sanity chain resolves
        $resolvedSpec = Client::first()->rentals->first()->equipment->first()->specification;
        $this->assertInstanceOf(Specification::class, $resolvedSpec);
    }
}
