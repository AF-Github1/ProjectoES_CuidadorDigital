<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Technician extends Model
{
    use HasFactory;

    protected $table = 'technician';

    protected $primaryKey = 'id_technician';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'phone',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function baseLocation(): HasOne
    {
        return $this->hasOne(Location::class, 'id_technician', 'id_technician');
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_technician', 'id_technician', 'id_order');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 1);
    }
}
