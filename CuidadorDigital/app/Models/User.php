<?php

namespace App\Models;

use App\Enums\NucleusPermission;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'birth_date',
        'conditions',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'birth_date' => 'date',
        ];
    }

    public function nucleusMemberships(): HasMany
    {
        return $this->hasMany(NucleusMember::class);
    }

    public function nuclei(): BelongsToMany
    {
        return $this->belongsToMany(Nucleus::class, 'nucleus_members')
            ->withPivot(['permission', 'is_super_admin'])
            ->withTimestamps();
    }

    public function ownedPatientNucleus(): HasOne
    {
        return $this->hasOne(Nucleus::class, 'patient_id');
    }

    public function isPatient(): bool
    {
        return $this->role === UserRole::Patient;
    }

    public function isCaregiver(): bool
    {
        return $this->role === UserRole::Caregiver;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY);

        if (! $parts) {
            return '?';
        }

        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr(end($parts), 0, 1));
    }

    public function membershipFor(Nucleus $nucleus): ?NucleusMember
    {
        if ($this->relationLoaded('nucleusMemberships')) {
            return $this->nucleusMemberships->firstWhere('nucleus_id', $nucleus->id);
        }

        return $this->nucleusMemberships()
            ->where('nucleus_id', $nucleus->id)
            ->first();
    }

    public function permissionIn(Nucleus $nucleus): ?NucleusPermission
    {
        return $this->membershipFor($nucleus)?->permission;
    }

    public function isSuperAdminOf(Nucleus $nucleus): bool
    {
        if ($nucleus->super_admin_id === $this->id) {
            return true;
        }

        return (bool) $this->membershipFor($nucleus)?->is_super_admin;
    }
}
