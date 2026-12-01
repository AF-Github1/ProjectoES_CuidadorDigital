<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    protected $table = 'location';

    protected $primaryKey = 'id_location';

    public $timestamps = false;

    protected $fillable = [
        'address',
        'name',
        'type',
        'postal_code',
        'latitude',
        'longitude',
        'id_technician',
        'id_user',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'id_technician', 'id_technician');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'id_user', 'id_user');
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'id_location', 'id_location');
    }

    public function scopeWarehouses(Builder $query): Builder
    {
        return $query->where('type', 'warehouse');
    }

    public function scopeWorksites(Builder $query): Builder
    {
        return $query->where('type', 'worksite');
    }
}
