<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NucleusConfig extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nucleus_id',
        'notification_interval_minutes',
        'notification_retries',
        'device_timeout_minutes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notification_interval_minutes' => 'integer',
            'notification_retries' => 'integer',
            'device_timeout_minutes' => 'integer',
        ];
    }

    public function nucleus(): BelongsTo
    {
        return $this->belongsTo(Nucleus::class);
    }
}
