<?php

namespace App\Models;

use App\Enums\DoseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoseLog extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nucleus_id',
        'schedule_id',
        'medication_id',
        'scheduled_for',
        'status',
        'consumed_dose',
        'consumed_at',
        'confirmed_by',
        'reminder_count',
        'last_reminded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
            'status' => DoseStatus::class,
            'consumed_dose' => 'float',
            'consumed_at' => 'datetime',
            'reminder_count' => 'integer',
            'last_reminded_at' => 'datetime',
        ];
    }

    public function nucleus(): BelongsTo
    {
        return $this->belongsTo(Nucleus::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
