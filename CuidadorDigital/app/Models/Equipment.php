<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipment extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'equipment';

    protected $primaryKey = 'pin';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'pin',
        'cat_code',
        'id_location',
        'id_category',
        'acquired_date',
        'description',
    ];

    protected $casts = [
        'pin' => 'integer',
        'acquired_date' => 'date',
    ];

    // Cada unidade física segue uma especificação técnica
    public function specification(): BelongsTo
    {
        return $this->belongsTo(Specification::class, 'cat_code', 'cat_code');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'id_location', 'id_location');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'id_category', 'id_category');
    }

    public function statusRecords(): HasMany
    {
        return $this->hasMany(StatusRecord::class, 'pin', 'pin');
    }

    // Relação muitos-para-muitos com alugueres através da tabela equipment_order
    public function rentals(): BelongsToMany
    {
        return $this->belongsToMany(RentalRecord::class, 'equipment_order', 'pin', 'id_record');
    }

    public function getNameAttribute(): string
    {
        $spec = $this->specification;

        if (! $spec) {
            return "Equipamento #{$this->pin}";
        }

        return trim("{$spec->name} {$spec->brand}");
    }

    public function getDailyPriceAttribute(): float
    {
        return (float) ($this->specification?->time_price ?? 0.0);
    }
}
