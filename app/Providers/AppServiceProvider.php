<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\HeldCart;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\SettingService;
use App\Support\Menu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Permission\Middleware\PermissionMiddleware;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Menu::class);
        $this->app->singleton(SettingService::class);
    }

    /**
     * Data notifikasi stok menipis untuk topbar; null bila user tidak berhak melihatnya.
     */
    private function lowStockNotification(): ?array
    {
        $user = auth()->user();

        if (! $user || ! $user->hasAnyPermission(['products.view', 'stock-card.view'])) {
            return null;
        }

        $query = Product::query()->active()->lowStock();
        $canProducts = $user->can('products.view');

        return [
            'count' => (clone $query)->count(),
            'items' => $query->with('unit:id,name')
                ->orderByRaw('stock - min_stock')
                ->limit(10)
                ->get(['id', 'name', 'stock', 'min_stock', 'unit_id']),
            'itemRoute' => $canProducts ? 'products.show' : 'stock-cards.show',
            'listUrl' => $canProducts ? route('products.index', ['stok' => 'menipis']) : route('stock-cards.index', ['stok' => 'menipis']),
        ];
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Tangkap N+1 query & atribut non-fillable yang terbuang selama development.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Nama pendek di kolom polymorphic (stock_movements.reference_type, activity_log, dll).
        Relation::enforceMorphMap([
            'user' => User::class,
            'category' => Category::class,
            'unit' => Unit::class,
            'product' => Product::class,
            'supplier' => Supplier::class,
            'customer' => Customer::class,
            'cash_shift' => CashShift::class,
            'sale' => Sale::class,
            'sale_return' => SaleReturn::class,
            'purchase' => Purchase::class,
            'stock_adjustment' => StockAdjustment::class,
            'held_cart' => HeldCart::class,
            'setting' => Setting::class,
        ]);

        // Middleware route (permission & akun aktif) juga diterapkan ulang pada setiap request update Livewire.
        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
            PermissionMiddleware::class,
        ]);

        Paginator::defaultView('pagination.default');

        View::composer('layouts.partials.sidebar', function ($view) {
            $view->with('menuGroups', app(Menu::class)->for(auth()->user()));
        });

        View::composer('layouts.partials.low-stock', function ($view) {
            $view->with('lowStock', $this->lowStockNotification());
        });
    }
}
