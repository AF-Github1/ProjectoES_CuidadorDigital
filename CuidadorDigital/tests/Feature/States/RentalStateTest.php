<?php

namespace Tests\Feature\States;

use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\RentalRecord;
use App\States\Rental\ActiveState;
use App\States\Rental\CancelledState;
use App\States\Rental\PendingPaymentState;
use App\States\Rental\RentalStateFactory;
use App\States\Rental\ReservedState;
use App\States\Rental\ReturnedState;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RentalStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_state_factory_maps_all_five_statuses(): void
    {
        $cases = [
            [RentalStatus::PendingPayment, PendingPaymentState::class, 'status-pending'],
            [RentalStatus::Reserved, ReservedState::class, 'status-reserved'],
            [RentalStatus::Active, ActiveState::class, 'status-active'],
            [RentalStatus::Returned, ReturnedState::class, 'status-returned'],
            [RentalStatus::Cancelled, CancelledState::class, 'status-cancelled'],
        ];

        foreach ($cases as [$status, $expectedClass, $expectedBadge]) {
            $rental = RentalRecord::factory()->create(['order_status' => $status->value]);
            $state = RentalStateFactory::for($rental);

            $this->assertInstanceOf($expectedClass, $state);
            $this->assertSame($status, $state->name());
            $this->assertSame($status->label(), $state->label());
            $this->assertSame($expectedBadge, $state->badgeColor());
        }
    }

    public function test_allowed_transitions_update_status_dates_and_price(): void
    {
        // PendingPayment -> pay() -> Reserved -> deliver() -> Active -> extend() -> return() -> Returned
        $rental = RentalRecord::factory()->pendingPayment()->create([
            'rental_date' => '2026-06-01',
            'max_return_date' => '2026-06-05',
            'price' => 500.00,
        ]);

        $this->assertTrue($rental->state()->can('pay'));
        $rental->state()->pay();
        $rental->refresh();
        $this->assertSame(RentalStatus::Reserved, $rental->order_status);

        // Extend while Reserved
        $this->assertTrue($rental->state()->can('extend'));
        $rental->state()->extend(Carbon::parse('2026-06-07'), 180.00);
        $rental->refresh();
        $this->assertSame('2026-06-07', $rental->max_return_date->toDateString());
        $this->assertSame(680.00, (float) $rental->price);

        // Deliver -> Active
        $this->assertTrue($rental->state()->can('deliver'));
        $rental->state()->deliver();
        $rental->refresh();
        $this->assertSame(RentalStatus::Active, $rental->order_status);

        // Extend while Active
        $this->assertTrue($rental->state()->can('extend'));
        $rental->state()->extend(Carbon::parse('2026-06-10'), 270.00);
        $rental->refresh();
        $this->assertSame('2026-06-10', $rental->max_return_date->toDateString());
        $this->assertSame(950.00, (float) $rental->price);

        // Return -> Returned
        $this->assertTrue($rental->state()->can('return'));
        $rental->state()->return(Carbon::parse('2026-06-09'));
        $rental->refresh();
        $this->assertSame(RentalStatus::Returned, $rental->order_status);
        $this->assertSame('2026-06-09', $rental->return_date->toDateString());

        // Cancel from PendingPayment and Reserved
        $pending = RentalRecord::factory()->pendingPayment()->create();
        $pending->state()->cancel();
        $this->assertSame(RentalStatus::Cancelled, $pending->fresh()->order_status);

        $reserved = RentalRecord::factory()->reserved()->create();
        $reserved->state()->cancel();
        $this->assertSame(RentalStatus::Cancelled, $reserved->fresh()->order_status);
    }

    /**
     * @return array<string, array{0: RentalStatus, 1: string}>
     */
    public static function forbiddenTransitionsProvider(): array
    {
        return [
            'pending_payment cannot deliver' => [RentalStatus::PendingPayment, 'deliver'],
            'pending_payment cannot return' => [RentalStatus::PendingPayment, 'return'],
            'pending_payment cannot extend' => [RentalStatus::PendingPayment, 'extend'],
            'reserved cannot pay' => [RentalStatus::Reserved, 'pay'],
            'reserved cannot return' => [RentalStatus::Reserved, 'return'],
            'active cannot pay' => [RentalStatus::Active, 'pay'],
            'active cannot deliver' => [RentalStatus::Active, 'deliver'],
            'active cannot cancel' => [RentalStatus::Active, 'cancel'],
            'returned cannot pay' => [RentalStatus::Returned, 'pay'],
            'returned cannot deliver' => [RentalStatus::Returned, 'deliver'],
            'returned cannot return' => [RentalStatus::Returned, 'return'],
            'returned cannot extend' => [RentalStatus::Returned, 'extend'],
            'returned cannot cancel' => [RentalStatus::Returned, 'cancel'],
            'cancelled cannot pay' => [RentalStatus::Cancelled, 'pay'],
            'cancelled cannot deliver' => [RentalStatus::Cancelled, 'deliver'],
            'cancelled cannot return' => [RentalStatus::Cancelled, 'return'],
            'cancelled cannot extend' => [RentalStatus::Cancelled, 'extend'],
            'cancelled cannot cancel' => [RentalStatus::Cancelled, 'cancel'],
        ];
    }

    #[DataProvider('forbiddenTransitionsProvider')]
    public function test_forbidden_transition_throws_invalid_rental_transition(RentalStatus $status, string $action): void
    {
        $rental = RentalRecord::factory()->create(['order_status' => $status->value]);
        $state = $rental->state();

        $this->assertFalse($state->can($action));
        $this->expectException(InvalidRentalTransition::class);

        match ($action) {
            'pay' => $state->pay(),
            'deliver' => $state->deliver(),
            'return' => $state->return(now()),
            'extend' => $state->extend(now()->addDays(15), 100.00),
            'cancel' => $state->cancel(),
        };
    }

    public function test_is_overdue_flag(): void
    {
        $overdue = RentalRecord::factory()->overdue()->create();
        $activeNotOverdue = RentalRecord::factory()->active()->create();
        $returnedPast = RentalRecord::factory()->returned()->create();

        $this->assertTrue($overdue->isOverdue());
        $this->assertFalse($activeNotOverdue->isOverdue());
        $this->assertFalse($returnedPast->isOverdue());
    }
}
