<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nucleus_id',
        'label',
        'times_to_take',
        'week_days',
        'start_date',
        'end_date',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'times_to_take' => 'array',
            'week_days' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function nucleus(): BelongsTo
    {
        return $this->belongsTo(Nucleus::class);
    }

    public function medications(): BelongsToMany
    {
        return $this->belongsToMany(Medication::class, 'medication_schedules')
            ->withPivot('dose_quantity')
            ->withTimestamps();
    }

    public function doseLogs(): HasMany
    {
        return $this->hasMany(DoseLog::class);
    }

    public function scopeActiveOn(Builder $query, CarbonInterface $date): Builder
    {
        $dateString = $date->toDateString();

        return $query
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $dateString)
            ->where(function (Builder $sub) use ($dateString): void {
                $sub->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $dateString);
            })
            ->whereJsonContains('week_days', $date->dayOfWeek);
    }

    public function appliesOnDate(CarbonInterface $date): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->start_date !== null && $date->toDateString() < $this->start_date->toDateString()) {
            return false;
        }

        if ($this->end_date !== null && $date->toDateString() > $this->end_date->toDateString()) {
            return false;
        }

        $weekDays = array_map('intval', $this->week_days ?? []);

        return in_array($date->dayOfWeek, $weekDays, true);
    }
}
