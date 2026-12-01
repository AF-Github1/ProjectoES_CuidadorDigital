<?php

namespace App\Models;

use App\Enums\AdminPermission;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;

    protected $table = 'admin';

    protected $primaryKey = 'id_admin';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'password',
        'permission',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'permission' => AdminPermission::class,
    ];

    // Registo de ações administrativas efetuadas por este administrador
    public function actions(): HasMany
    {
        return $this->hasMany(AdminActionHistory::class, 'id_admin', 'id_admin');
    }

    public function isFull(): bool
    {
        return $this->permission === AdminPermission::Full;
    }

    public function isPartial(): bool
    {
        return $this->permission === AdminPermission::Partial;
    }

    public function isReadOnly(): bool
    {
        return $this->permission === AdminPermission::ReadOnly;
    }
}
