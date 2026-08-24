<?php

namespace App\Modules\Loan\Providers;

use Illuminate\Support\ServiceProvider;

class LoanServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Routes diload secara terpusat oleh App\Providers\ModuleServiceProvider
        // agar konsisten untuk semua module (termasuk Catalog & User yang
        // tidak memanggil loadRoutesFrom() di sini).
    }
}
