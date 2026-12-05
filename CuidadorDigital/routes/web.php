<?php

/*
|--------------------------------------------------------------------------
| Authorization conventions for web route groups
|--------------------------------------------------------------------------
| - Public routes: open to guests, clients, and admins.
| - Client account routes (/conta): ['not-admin', 'auth:client']
| - Cart / checkout / rental actions (Blocks 10–11): ['not-admin', 'auth:client', 'can:rent']
| - Admin area (/admin): ['not-client', 'auth:admin', 'can:admin.view']
|   - Inventory CRUD sub-group: add 'can:admin.manage-inventory'
|   - Rental processing / orders sub-group: add 'can:admin.process-rentals'
|   - Force-edit clients & rentals sub-group: add 'can:admin.force-edit-clients'
|   - Admin users CRUD sub-group: add 'can:admin.manage-admins'
*/

use App\Http\Controllers\Admin\ActionHistoryController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EquipmentController as AdminEquipmentController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\RentalController as AdminRentalController;
use App\Http\Controllers\Admin\SpecificationController as AdminSpecificationController;
use App\Http\Controllers\Admin\StatusRecordController as AdminStatusRecordController;
use App\Http\Controllers\Admin\TechnicianController as AdminTechnicianController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\ExtensionController;
use App\Http\Controllers\Client\PaymentController;
use App\Http\Controllers\Client\ProfileController as ClientProfileController;
use App\Http\Controllers\Client\RentalController as ClientRentalController;
use App\Http\Controllers\Client\ReturnController;
use App\Http\Controllers\Client\SupportRequestController;
use App\Http\Controllers\Client\WorksiteController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/equipamentos', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/equipamentos/categoria/{category}', [CatalogController::class, 'category'])->name('catalog.category');
Route::get('/equipamentos/{equipment}', [CatalogController::class, 'show'])
    ->whereNumber('equipment')
    ->name('catalog.show');

Route::middleware('guest:client,admin')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/registo', [RegisterController::class, 'create'])->name('register');
    Route::post('/registo', [RegisterController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');
});

Route::post('/logout', [LogoutController::class, 'destroy'])
    ->middleware('auth:client,admin')
    ->name('logout');

Route::middleware(['not-admin', 'auth:client', 'can:rent'])->group(function () {
    Route::get('/carrinho', [CartController::class, 'index'])->name('cart.index');
    Route::post('/carrinho/{equipment}', [CartController::class, 'store'])
        ->whereNumber('equipment')
        ->name('cart.add');
    Route::delete('/carrinho/{equipment}', [CartController::class, 'destroy'])
        ->whereNumber('equipment')
        ->name('cart.remove');
    Route::delete('/carrinho', [CartController::class, 'clear'])->name('cart.clear');

    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/alugueres/{rental}/pagamento', [PaymentController::class, 'create'])
        ->whereNumber('rental')
        ->name('payment.create');
    Route::post('/alugueres/{rental}/pagamento', [PaymentController::class, 'store'])
        ->whereNumber('rental')
        ->name('payment.store');
    Route::get('/alugueres/{rental}/confirmacao', [PaymentController::class, 'confirmation'])
        ->whereNumber('rental')
        ->name('payment.confirmation');

    Route::prefix('conta/alugueres/{rental}')
        ->whereNumber('rental')
        ->name('client.rentals.')
        ->group(function () {
            Route::post('/devolver', [ReturnController::class, 'store'])->name('return');
            Route::get('/prolongar', [ExtensionController::class, 'create'])->name('extend.create');
            Route::post('/prolongar', [ExtensionController::class, 'store'])->name('extend.store');
            Route::get('/assistencia', [SupportRequestController::class, 'create'])->name('support.create');
            Route::post('/assistencia', [SupportRequestController::class, 'store'])->name('support.store');
        });
});

Route::middleware(['not-admin', 'auth:client'])
    ->prefix('conta')
    ->name('client.')
    ->group(function () {
        Route::get('/', [ClientDashboardController::class, 'index'])->name('dashboard');

        Route::get('/perfil', [ClientProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/perfil', [ClientProfileController::class, 'update'])->name('profile.update');

        Route::get('/alugueres', [ClientRentalController::class, 'index'])->name('rentals.index');
        Route::get('/alugueres/{rental}', [ClientRentalController::class, 'show'])
            ->whereNumber('rental')
            ->name('rentals.show');
        Route::post('/alugueres/{rental}/cancelar', [ClientRentalController::class, 'cancel'])
            ->whereNumber('rental')
            ->name('rentals.cancel');

        Route::resource('obras', WorksiteController::class)
            ->except(['show'])
            ->names('worksites')
            ->parameters(['obras' => 'worksite'])
            ->whereNumber('worksite');
    });

Route::middleware(['not-client', 'auth:admin', 'can:admin.view'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/clientes', [AdminClientController::class, 'index'])->name('clients.index');
        Route::get('/clientes/{client}', [AdminClientController::class, 'show'])
            ->whereNumber('client')
            ->name('clients.show');

        Route::get('/alugueres', [AdminRentalController::class, 'index'])->name('rentals.index');
        Route::get('/alugueres/{rental}', [AdminRentalController::class, 'show'])
            ->whereNumber('rental')
            ->name('rentals.show');

        Route::get('/pedidos', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/pedidos/{order}', [AdminOrderController::class, 'show'])
            ->whereNumber('order')
            ->name('orders.show');

        Route::middleware('can:admin.process-rentals')->group(function () {
            Route::post('/alugueres/{rental}/entregar', [AdminRentalController::class, 'deliver'])
                ->whereNumber('rental')
                ->name('rentals.deliver');
            Route::post('/alugueres/{rental}/devolver', [AdminRentalController::class, 'return'])
                ->whereNumber('rental')
                ->name('rentals.return');
            Route::put('/pedidos/{order}', [AdminOrderController::class, 'update'])
                ->whereNumber('order')
                ->name('orders.update');

            Route::post('/tickets/pedidos/{order}/assumir', [AdminTicketController::class, 'claimOrder'])
                ->whereNumber('order')
                ->name('tickets.orders.claim');
            Route::post('/tickets/pedidos/{order}/libertar', [AdminTicketController::class, 'releaseOrder'])
                ->whereNumber('order')
                ->name('tickets.orders.release');
            Route::post('/tickets/pedidos/{order}/encerrar', [AdminTicketController::class, 'resolveOrder'])
                ->whereNumber('order')
                ->name('tickets.orders.resolve');

            Route::post('/tickets/alugueres/{rental}/assumir', [AdminTicketController::class, 'claimRental'])
                ->whereNumber('rental')
                ->name('tickets.rentals.claim');
            Route::post('/tickets/alugueres/{rental}/libertar', [AdminTicketController::class, 'releaseRental'])
                ->whereNumber('rental')
                ->name('tickets.rentals.release');
            Route::post('/tickets/alugueres/{rental}/encerrar', [AdminTicketController::class, 'resolveRental'])
                ->whereNumber('rental')
                ->name('tickets.rentals.resolve');
        });

        Route::middleware('can:admin.force-edit-clients')->group(function () {
            Route::get('/clientes/{client}/editar', [AdminClientController::class, 'edit'])
                ->whereNumber('client')
                ->name('clients.edit');
            Route::put('/clientes/{client}', [AdminClientController::class, 'update'])
                ->whereNumber('client')
                ->name('clients.update');

            Route::get('/alugueres/{rental}/editar', [AdminRentalController::class, 'edit'])
                ->whereNumber('rental')
                ->name('rentals.edit');
            Route::put('/alugueres/{rental}', [AdminRentalController::class, 'update'])
                ->whereNumber('rental')
                ->name('rentals.update');
            Route::post('/alugueres/{rental}/cancelar', [AdminRentalController::class, 'cancel'])
                ->whereNumber('rental')
                ->name('rentals.cancel');
        });

        // Audit log (read-only for all admins)
        Route::get('/registo-acoes', [ActionHistoryController::class, 'index'])->name('actions.index');

        // Inventory management: register create/store/edit/update/destroy (manage-inventory) BEFORE {param} show (admin.view)
        Route::prefix('inventario')->group(function () {
            Route::middleware('can:admin.manage-inventory')->group(function () {
                Route::resource('equipamentos', AdminEquipmentController::class)
                    ->except(['index', 'show'])
                    ->names('equipment')
                    ->parameters(['equipamentos' => 'equipment'])
                    ->whereNumber('equipment');

                Route::post('equipamentos/{equipment}/restaurar', [AdminEquipmentController::class, 'restore'])
                    ->withTrashed()
                    ->whereNumber('equipment')
                    ->name('equipment.restore');

                Route::resource('especificacoes', AdminSpecificationController::class)
                    ->except(['index', 'show'])
                    ->names('specifications')
                    ->parameters(['especificacoes' => 'specification'])
                    ->whereNumber('specification');

                Route::resource('categorias', AdminCategoryController::class)
                    ->except(['index', 'show'])
                    ->names('categories')
                    ->parameters(['categorias' => 'category'])
                    ->whereNumber('category');

                Route::resource('locais', AdminLocationController::class)
                    ->except(['index', 'show'])
                    ->names('locations')
                    ->parameters(['locais' => 'location'])
                    ->whereNumber('location');

                Route::resource('tecnicos', AdminTechnicianController::class)
                    ->except(['index', 'show'])
                    ->names('technicians')
                    ->parameters(['tecnicos' => 'technician'])
                    ->whereNumber('technician');

                Route::resource('indisponibilidades', AdminStatusRecordController::class)
                    ->except(['index', 'show'])
                    ->names('status-records')
                    ->parameters(['indisponibilidades' => 'status_record'])
                    ->whereNumber('status_record');
            });

            Route::middleware('can:admin.purge-equipment')->group(function () {
                Route::delete('equipamentos/{equipment}/purgar', [AdminEquipmentController::class, 'purge'])
                    ->withTrashed()
                    ->whereNumber('equipment')
                    ->name('equipment.purge');
            });

            Route::resource('equipamentos', AdminEquipmentController::class)
                ->only(['index', 'show'])
                ->names('equipment')
                ->parameters(['equipamentos' => 'equipment'])
                ->whereNumber('equipment')
                ->withTrashed(['show']);

            Route::resource('especificacoes', AdminSpecificationController::class)
                ->only(['index', 'show'])
                ->names('specifications')
                ->parameters(['especificacoes' => 'specification'])
                ->whereNumber('specification');

            Route::resource('categorias', AdminCategoryController::class)
                ->only(['index', 'show'])
                ->names('categories')
                ->parameters(['categorias' => 'category'])
                ->whereNumber('category');

            Route::resource('locais', AdminLocationController::class)
                ->only(['index', 'show'])
                ->names('locations')
                ->parameters(['locais' => 'location'])
                ->whereNumber('location');

            Route::resource('tecnicos', AdminTechnicianController::class)
                ->only(['index', 'show'])
                ->names('technicians')
                ->parameters(['tecnicos' => 'technician'])
                ->whereNumber('technician');

            Route::resource('indisponibilidades', AdminStatusRecordController::class)
                ->only(['index', 'show'])
                ->names('status-records')
                ->parameters(['indisponibilidades' => 'status_record'])
                ->whereNumber('status_record');
        });

        // Admin accounts management (full admin only)
        Route::middleware('can:admin.manage-admins')->group(function () {
            Route::resource('administradores', AdminUserController::class)
                ->except(['show'])
                ->names('admins')
                ->parameters(['administradores' => 'admin'])
                ->whereNumber('admin');
        });
    });
