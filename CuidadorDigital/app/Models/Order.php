<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Order extends Model
{
    use HasFactory;

    public const CLAIM_TTL_DAYS = 7;

    protected $table = 'order';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'user',
        'technician',
        'price',
        'id_record',
        'type',
        'support_type',
        'status',
        'description',
        'requested_return_date',
        'technicians_requested',
        'claimed_by_admin_id',
        'claimed_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'requested_return_date' => 'date',
        'technicians_requested' => 'integer',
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
        return $this->belongsTo(Client::class, 'user', 'id_user');
    }

    public function leadTechnician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'technician', 'id_technician');
    }

    public function technicians(): BelongsToMany
    {
        return $this->belongsToMany(Technician::class, 'order_technician', 'id_order', 'id_technician');
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(RentalRecord::class, 'id_record', 'id_record');
    }

    public function scopeSupport(Builder $query): Builder
    {
        return $query->where('type', 'support');
    }

    public function scopeExtension(Builder $query): Builder
    {
        return $query->where('type', 'extension');
    }
}
