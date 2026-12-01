<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminActionHistory extends Model
{
    use HasFactory;

    protected $table = 'admin_action_history';

    protected $primaryKey = 'id_action';

    public $timestamps = false;

    protected $fillable = [
        'id_admin',
        'description',
        'action_date',
    ];

    protected $casts = [
        'action_date' => 'datetime',
    ];

    // Ação pertence a um administrador
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }
}
