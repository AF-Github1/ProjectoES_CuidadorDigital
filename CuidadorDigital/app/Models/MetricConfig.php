<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetricConfig extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nucleus_id',
        'metric_type',
        'webhook_source',
        'unit',
        'min_limit',
        'max_limit',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_limit' => 'float',
            'max_limit' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function nucleus(): BelongsTo
    {
        return $this->belongsTo(Nucleus::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(MetricRecord::class);
    }

    public function isValueIrregular(float $value): bool
    {
        return $value < $this->min_limit || $value > $this->max_limit;
    }
}
