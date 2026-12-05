<?php

namespace App\Models;

use App\Enums\RentalStatus;
use App\States\Rental\RentalState;
use App\States\Rental\RentalStateFactory;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalRecord extends Model
{
    use HasFactory;

    public const CLAIM_TTL_DAYS = 7;

    protected $table = 'rental_record';

    protected $primaryKey = 'id_record';

    public $timestamps = true;

    protected $fillable = [
        'id_user',
        'id_location',
        'order_status',
        'rental_date',
        'return_date',
        'max_return_date',
        'price',
        'description',
        'claimed_by_admin_id',
        'claimed_at',
    ];

    protected $casts = [
        'order_status' => RentalStatus::class,
        'rental_date' => 'date',
        'return_date' => 'date',
        'max_return_date' => 'date',
        'price' => 'decimal:2',
        'claimed_by_admin_id' => 'integer',
        'claimed_at' => 'datetime',
    ];

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'claimed_by_admin_id', 'id_admin');
    }

    public function isActivelyClaimed(): bool
    {
        return $this->claimed_by_admin_id !== null
            && $this->claimed_at !== null
            && $this->claimed_at->greaterThan(now()->subDays(self::CLAIM_TTL_DAYS));
    }

    public function isClaimedBy(Admin $admin): bool
    {
        return $this->isActivelyClaimed()
            && (int) $this->claimed_by_admin_id === (int) $admin->id_admin;
    }

    public function isClaimedByOther(Admin $admin): bool
    {
        return $this->isActivelyClaimed()
            && (int) $this->claimed_by_admin_id !== (int) $admin->id_admin;
    }

    public function scopeVisibleInQueueFor(Builder $query, Admin $admin, bool $includeOthers = false): Builder
    {
        if ($includeOthers && $admin->isFull()) {
            return $query;
        }

        $cutoff = now()->subDays(self::CLAIM_TTL_DAYS)->toDateTimeString();

        return $query->where(function (Builder $q) use ($admin, $cutoff): void {
            $q->whereNull('claimed_by_admin_id')
                ->orWhereNull('claimed_at')
                ->orWhere('claimed_at', '<=', $cutoff)
                ->orWhere('claimed_by_admin_id', $admin->id_admin);
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'id_user', 'id_user');
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'equipment_order', 'id_record', 'pin')
            ->withTrashed();
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'id_location', 'id_location');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'id_record', 'id_record');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'id_record', 'id_record');
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('order_status', RentalStatus::blockingValues());
    }

    public function scopeOverlapping(Builder $query, CarbonInterface|string $from, CarbonInterface|string $to): Builder
    {
        $fromDate = Carbon::parse($from)->toDateString();
        $toDate = Carbon::parse($to)->toDateString();

        return $query
            ->whereDate('rental_date', '<=', $toDate)
            ->whereDate('max_return_date', '>=', $fromDate);
    }

    public function scopeBlockingBetween(Builder $query, CarbonInterface|string $from, CarbonInterface|string $to): Builder
    {
        $fromDate = Carbon::parse($from)->toDateString();
        $toDate = Carbon::parse($to)->toDateString();
        $todayDate = today()->toDateString();

        return $query
            ->blocking()
            ->whereDate('rental_date', '<=', $toDate)
            ->where(function (Builder $q) use ($fromDate, $toDate, $todayDate): void {
                $q->whereDate('max_return_date', '>=', $fromDate);

                // Unreturned overdue active rentals continue occupying the equipment until returned.
                if ($toDate >= $todayDate) {
                    $q->orWhere(function (Builder $overdue) use ($todayDate): void {
                        $overdue->where('order_status', RentalStatus::Active->value)
                            ->whereDate('max_return_date', '<', $todayDate);
                    });
                }
            });
    }

    public function days(): int
    {
        $fromUtc = Carbon::createFromFormat('!Y-m-d', $this->rental_date->toDateString(), 'UTC');
        $untilUtc = Carbon::createFromFormat('!Y-m-d', $this->max_return_date->toDateString(), 'UTC');

        return (int) $fromUtc->diffInDays($untilUtc) + 1;
    }

    public function state(): RentalState
    {
        return RentalStateFactory::for($this);
    }

    public function isOverdue(): bool
    {
        return $this->order_status === RentalStatus::Active
            && $this->max_return_date->copy()->startOfDay()->lessThan(now()->startOfDay());
    }
}
