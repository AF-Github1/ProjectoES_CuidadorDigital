<?php

namespace App\Models;

use App\Enums\MedicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medication extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nucleus_id',
        'name',
        'dosage_quantity',
        'unit_type',
        'total_quantity',
        'min_quantity',
        'status',
        'expiry_date',
        'added_date',
        'opened_at',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dosage_quantity' => 'float',
            'total_quantity' => 'float',
            'min_quantity' => 'float',
            'status' => MedicationStatus::class,
            'expiry_date' => 'date',
            'added_date' => 'date',
            'opened_at' => 'date',
        ];
    }

    public function nucleus(): BelongsTo
    {
        return $this->belongsTo(Nucleus::class);
    }

    public function schedules(): BelongsToMany
    {
        return $this->belongsToMany(Schedule::class, 'medication_schedules')
            ->withPivot('dose_quantity')
            ->withTimestamps();
    }

    public function doseLogs(): HasMany
    {
        return $this->hasMany(DoseLog::class);
    }

    public function computeStatus(): MedicationStatus
    {
        if ($this->expiry_date !== null && $this->expiry_date->lt(now()->startOfDay())) {
            return MedicationStatus::Expired;
        }

        if ($this->total_quantity <= 0) {
            return MedicationStatus::OutOfStock;
        }

        if ($this->total_quantity <= $this->min_quantity) {
            return MedicationStatus::LowStock;
        }

        return MedicationStatus::Normal;
    }

    public function isOpenTooLong(): bool
    {
        return $this->opened_at !== null && $this->opened_at->lte(now()->subYear());
    }

    public function stockPercentage(): int
    {
        if ($this->total_quantity <= 0) {
            return 0;
        }

        $targetStock = $this->min_quantity > 0 ? $this->min_quantity * 4 : max($this->total_quantity, 1.0);

        return (int) min(100, max(0, round(($this->total_quantity / $targetStock) * 100)));
    }
}
