<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Client;

class ClientPolicy
{
    public function view(Client|Admin $user, Client $client): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        return (int) $user->id_user === (int) $client->id_user;
    }

    public function update(Client|Admin $user, Client $client): bool
    {
        if ($user instanceof Admin) {
            return $user->isFull();
        }

        return (int) $user->id_user === (int) $client->id_user;
    }
}
