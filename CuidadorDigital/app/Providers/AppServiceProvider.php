<?php

namespace App\Providers;

use App\Models\Nucleus;
use App\Policies\NucleusPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Nucleus::class, NucleusPolicy::class);
    }
}
