<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('nucleus.{nucleusId}', function (User $user, int $nucleusId): bool {
    return $user->nucleusMemberships()->where('nucleus_id', $nucleusId)->exists();
});
