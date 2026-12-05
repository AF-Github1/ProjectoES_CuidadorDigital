<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusRecord extends Model
{
    use HasFactory;

    public const STATUSES = [
        'manutenção' => 'Manutenção',
        'avaria' => 'Avaria',
        'inspeção' => 'Inspeção',
        'outro' => 'Outro',
    ];

    protected $table = 'status_record';

    protected $primaryKey = 'id_status_record';

    public $timestamps = false;

    protected $fillable = [
        'pin',
        'status',
        'start_date',
        'end_date',
        'reason',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'pin', 'pin')->withTrashed();
    }

    public function scopeActiveBetween(Builder $query, CarbonInterface|string $from, CarbonInterface|string $to): Builder
    {
        $fromDate = $from instanceof CarbonInterface
            ? $from
            : (str_contains($from, ':') ? Carbon::parse($from) : Carbon::parse($from)->startOfDay());

        $toDate = $to instanceof CarbonInterface
            ? $to
            : (str_contains($to, ':') ? Carbon::parse($to) : Carbon::parse($to)->endOfDay());

        return $query
            ->where('start_date', '<=', $toDate->toDateTimeString())
            ->where(function (Builder $q) use ($fromDate) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $fromDate->toDateTimeString());
            });
    }
}
