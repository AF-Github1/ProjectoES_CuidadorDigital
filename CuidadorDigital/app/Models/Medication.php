<?php

namespace App\Models;

use App\Enums\MedicationPackageStatus;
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
     * Unit types whose opened shelf-life alert threshold is 3 months (instead of 1 year for pills/solids).
     *
     * @var list<string>
     */
    public const SHORT_SHELF_LIFE_UNITS = [
        'ml',
        'gotas',
        'xarope',
        'colírio',
        'colirio',
        'creme',
        'pomada',
        'gel',
        'suspensão',
        'suspensao',
        'líquido',
        'liquido',
        'spray',
        'ampolas',
    ];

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

    public function packages(): HasMany
    {
        return $this->hasMany(MedicationPackage::class);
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

    public function isShortShelfLifeAfterOpening(): bool
    {
        $unit = mb_strtolower(trim((string) $this->unit_type));
        foreach (self::SHORT_SHELF_LIFE_UNITS as $keyword) {
            if ($unit === $keyword || str_contains($unit, $keyword)) {
                return true;
            }
        }

        return false;
    }

    public function openedAlertMonths(): int
    {
        return $this->isShortShelfLifeAfterOpening() ? 3 : 12;
    }

    public function openedAlertPeriodLabel(): string
    {
        return $this->openedAlertMonths() === 3 ? '3 meses' : '1 ano';
    }

    public function defaultPackageType(): string
    {
        $unit = mb_strtolower(trim((string) $this->unit_type));

        return match (true) {
            in_array($unit, ['ml', 'xarope', 'suspensão', 'suspensao', 'líquido', 'liquido'], true) => 'frasco',
            in_array($unit, ['gotas', 'colírio', 'colirio'], true) => 'conta-gotas',
            in_array($unit, ['creme', 'pomada', 'gel'], true) => 'bisnaga',
            $unit === 'spray' => 'spray',
            $unit === 'ampolas' => 'ampolas',
            default => 'caixa',
        };
    }

    public function activeOpenPackage(): ?MedicationPackage
    {
        if ($this->relationLoaded('packages')) {
            return $this->packages->first(
                fn (MedicationPackage $pkg): bool => $pkg->status === MedicationPackageStatus::Open
            );
        }

        return $this->packages()
            ->where('status', MedicationPackageStatus::Open->value)
            ->orderByDesc('id')
            ->first();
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
        $months = $this->openedAlertMonths();

        return $this->opened_at !== null && $this->opened_at->lte(now()->startOfDay()->subMonths($months));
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
