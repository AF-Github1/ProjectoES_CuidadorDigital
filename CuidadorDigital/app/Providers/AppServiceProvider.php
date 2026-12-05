<?php

namespace App\Providers;

use App\Commands\CommandInvoker;
use App\Models\Admin;
use App\Models\Client;
use App\Models\RentalRecord;
use App\Policies\ClientPolicy;
use App\Policies\RentalRecordPolicy;
use App\Services\AdminActionLogger;
use App\Services\AvailabilityService;
use App\Services\PricingCalculator;
use App\Services\RentalManager;
use App\View\Composers\NavigationComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CommandInvoker::class, function ($app) {
            return new CommandInvoker($app->make(AdminActionLogger::class));
        });

        $this->app->singleton(RentalManager::class, function ($app) {
            return new RentalManager(
                $app->make(CommandInvoker::class),
                $app->make(AvailabilityService::class),
                $app->make(PricingCalculator::class),
            );
        });
    }

    public function boot(): void
    {
        Gate::policy(RentalRecord::class, RentalRecordPolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);

        Gate::define('rent', fn ($user): bool => $user instanceof Client);

        Gate::define('admin.view', fn ($user): bool => $user instanceof Admin);

        Gate::define(
            'admin.manage-inventory',
            fn ($user): bool => $user instanceof Admin && ($user->isFull() || $user->isPartial())
        );

        Gate::define(
            'admin.process-rentals',
            fn ($user): bool => $user instanceof Admin && ($user->isFull() || $user->isPartial())
        );

        Gate::define(
            'admin.force-edit-clients',
            fn ($user): bool => $user instanceof Admin && $user->isFull()
        );

        Gate::define(
            'admin.manage-admins',
            fn ($user): bool => $user instanceof Admin && $user->isFull()
        );

        Gate::define(
            'admin.purge-equipment',
            fn ($user): bool => $user instanceof Admin && $user->isFull()
        );

        Paginator::defaultView('vendor.pagination.tailwind');

        View::composer('layouts.app', NavigationComposer::class);
    }
}
