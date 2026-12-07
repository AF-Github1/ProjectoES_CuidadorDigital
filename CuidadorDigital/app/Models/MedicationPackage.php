<?php

namespace App\Models;

use App\Enums\MedicationPackageStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class MedicationPackage extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'medication_id',
        'label',
        'package_type',
        'initial_quantity',
        'remaining_quantity',
        'status',
        'expiry_date',
        'opened_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'initial_quantity' => 'float',
            'remaining_quantity' => 'float',
            'status' => MedicationPackageStatus::class,
            'expiry_date' => 'date',
            'opened_at' => 'date',
        ];
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    public function displayLabel(): string
    {
        if (is_string($this->label) && trim($this->label) !== '') {
            return trim($this->label);
        }

        return ucfirst($this->package_type).' #'.$this->id;
    }

    public function isPrintedExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->lt(now()->startOfDay());
    }

    public function openAlertMonths(): int
    {
        $medication = $this->medication;
        if ($medication !== null && $medication->isShortShelfLifeAfterOpening()) {
            return 3;
        }

        $shortPackageTypes = ['frasco', 'bisnaga', 'conta-gotas', 'gotas', 'spray', 'tubo'];
        if (in_array(mb_strtolower(trim((string) $this->package_type)), $shortPackageTypes, true)) {
            return 3;
        }

        return 12;
    }

    public function openExpiryDate(): ?Carbon
    {
        if ($this->opened_at === null) {
            return null;
        }

        return $this->opened_at->copy()->addMonths($this->openAlertMonths());
    }

    public function isOpenTooLong(): bool
    {
        if ($this->status !== MedicationPackageStatus::Open || $this->opened_at === null) {
            return false;
        }

        return $this->opened_at->lte(now()->startOfDay()->subMonths($this->openAlertMonths()));
    }
}
