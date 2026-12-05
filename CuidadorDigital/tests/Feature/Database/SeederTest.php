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
        $demoClient = Client::where('email', 'client@client.com')->first();
        $fullAdmin = Admin::where('email', 'admin@admin.com')->first();
        $partialAdmin = Admin::where('email', 'partial@partial.com')->first();
        $readOnlyAdmin = Admin::where('email', 'readonly@readonly.com')->first();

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

        // 5-year historical coverage
        $oldestRental = RentalRecord::orderBy('rental_date')->first();
        $this->assertNotNull($oldestRental);
        $this->assertTrue($oldestRental->rental_date->lessThanOrEqualTo(now()->subMonths(54)));

        // Discarded equipment with preserved rental & maintenance history
        $discardedCount = Equipment::onlyTrashed()->count();
        $this->assertGreaterThanOrEqual(10, $discardedCount);
        $discardedWithRentals = Equipment::onlyTrashed()->whereHas('rentals')->count();
        $this->assertGreaterThan(0, $discardedWithRentals);

        // Healthy operational queues: overdue rentals & pending orders
        $overdueCount = RentalRecord::where('order_status', RentalStatus::Active->value)
            ->whereDate('max_return_date', '<', today()->toDateString())
            ->count();
        $this->assertGreaterThanOrEqual(5, $overdueCount);
        $this->assertGreaterThanOrEqual(5, Order::where('status', 'pending')->count());

        // Seasonality: May–Oct peak monthly average > Dec–Feb winter trough monthly average
        $allPaid = RentalRecord::whereIn('order_status', [
            RentalStatus::Reserved->value,
            RentalStatus::Active->value,
            RentalStatus::Returned->value,
        ])->get(['rental_date']);

        $peakCount = $allPaid->filter(fn (RentalRecord $r): bool => in_array((int) $r->rental_date->month, [5, 6, 7, 8, 9, 10], true))->count();
        $winterCount = $allPaid->filter(fn (RentalRecord $r): bool => in_array((int) $r->rental_date->month, [12, 1, 2], true))->count();
        $this->assertGreaterThan($winterCount / 3, $peakCount / 6);

        // Pareto concentration: top 3 mega-contractors account for > 25% of all rentals
        $top3Rentals = Client::withCount('rentals')->orderByDesc('rentals_count')->take(3)->get()->sum('rentals_count');
        $this->assertGreaterThan($allPaid->count() * 0.25, $top3Rentals);
    }
}
