<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Nucleus extends Model
{
    use HasFactory;

    protected $table = 'nuclei';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'patient_id',
        'super_admin_id',
        'device_api_token',
        'device_status',
        'last_device_heartbeat_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_status' => DeviceStatus::class,
            'last_device_heartbeat_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $nucleus): void {
            if (empty($nucleus->device_api_token)) {
                $nucleus->device_api_token = Str::random(48);
            }
        });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'super_admin_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(NucleusMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'nucleus_members')
            ->withPivot(['permission', 'is_super_admin'])
            ->withTimestamps();
    }

    public function config(): HasOne
    {
        return $this->hasOne(NucleusConfig::class);
    }

    public function inviteLinks(): HasMany
    {
        return $this->hasMany(InviteLink::class);
    }

    public function channels(): HasMany
    {
        return $this->hasMany(Channel::class);
    }

    public function medications(): HasMany
    {
        return $this->hasMany(Medication::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function doseLogs(): HasMany
    {
        return $this->hasMany(DoseLog::class);
    }

    public function metricConfigs(): HasMany
    {
        return $this->hasMany(MetricConfig::class);
    }

    public function metricRecords(): HasMany
    {
        return $this->hasMany(MetricRecord::class);
    }

    public function locationRecords(): HasMany
    {
        return $this->hasMany(LocationRecord::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(NucleusNotification::class, 'nucleus_id');
    }
}
