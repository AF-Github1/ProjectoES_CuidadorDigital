<?php

namespace App\Models;

use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NucleusNotification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nucleus_id',
        'schedule_id',
        'dose_log_id',
        'metric_config_id',
        'event_type',
        'severity',
        'occurred_at',
        'message',
        'status',
        'resolved_at',
        'resolved_by',
        'external_delivery_failed',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => NotificationType::class,
            'severity' => NotificationSeverity::class,
            'status' => NotificationStatus::class,
            'occurred_at' => 'datetime',
            'resolved_at' => 'datetime',
            'external_delivery_failed' => 'boolean',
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

    public function doseLog(): BelongsTo
    {
        return $this->belongsTo(DoseLog::class);
    }

    public function metricConfig(): BelongsTo
    {
        return $this->belongsTo(MetricConfig::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeAlerts(Builder $query): Builder
    {
        return $query->whereNotIn('event_type', [
            NotificationType::DoseConfirmed->value,
            NotificationType::DoseDue->value,
        ]);
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->where('status', '!=', NotificationStatus::Resolved->value);
    }

    public function scopeForStatus(Builder $query, string|NotificationStatus $status): Builder
    {
        $value = $status instanceof NotificationStatus ? $status->value : $status;

        return $query->where('status', $value);
    }
}
