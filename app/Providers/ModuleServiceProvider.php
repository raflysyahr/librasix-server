<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Database\Eloquent\Factories\Factory;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Daftar semua module yang aktif.
     * Urutan penting: Payment butuh routes Midtrans notification tanpa middleware.
     */
    protected array $modules = [
        'Catalog',
        'Loan',
        'Payment',
        'Review',
        'User',
    ];

    public function register(): void
    {
        foreach ($this->modules as $module) {
            $providerClass = "App\\Modules\\{$module}\\Providers\\{$module}ServiceProvider";
            if (class_exists($providerClass)) {
                $this->app->register($providerClass);
            }
        }

        // Factory resolver untuk model di dalam App\Modules\*\Models\*.
        // Laravel's default resolver menghasilkan
        // Database\Factories\Modules\{Module}\Models\{Name}Factory yang tidak ada.
        // Semua factory berada di Database\Factories\{Name}Factory (flat),
        // jadi kita map nama class model (basename) ke lokasi factory tersebut.
        Factory::guessFactoryNamesUsing(function (string $modelName) {
            $basename = class_basename($modelName);
            return "Database\\Factories\\{$basename}Factory";
        });
    }

    public function boot(): void
    {
        // Load routes dari setiap module secara eksplisit.
        // Beberapa module (Catalog, User) tidak memanggil loadRoutesFrom()
        // di boot() mereka, jadi kita handle di sini untuk konsistensi.
        $modulesPath = base_path('app/Modules');

        foreach ($this->modules as $module) {
            $routeFile = "{$modulesPath}/{$module}/Routes/web.php";
            if (file_exists($routeFile)) {
                Route::middleware('web')
                    ->group($routeFile);
            }

            $apiRouteFile = "{$modulesPath}/{$module}/Routes/api.php";
            if (file_exists($apiRouteFile)) {
                Route::prefix('api')
                    ->middleware('api')
                    ->group($apiRouteFile);
            }
        }

        // Load views dari resources/views agar helper view() tetap bekerja.
        // (View di-render dari resources/views/{module}/...)
    }
}
