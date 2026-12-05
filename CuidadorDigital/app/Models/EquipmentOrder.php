<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentOrder extends Model
{
    use HasFactory;

    protected $table = 'equipment_order';

    protected $primaryKey = 'id_order';

    public $timestamps = false;

    protected $fillable = [
        'pin',
        'id_record',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'pin', 'pin')->withTrashed();
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(RentalRecord::class, 'id_record', 'id_record');
    }
}
