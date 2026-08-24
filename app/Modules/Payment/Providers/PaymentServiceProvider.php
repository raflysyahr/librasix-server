<?php
namespace App\Modules\Payment\Providers;

use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Routes diload secara terpusat oleh App\Providers\ModuleServiceProvider
        // agar konsisten untuk semua module.
    }
}
