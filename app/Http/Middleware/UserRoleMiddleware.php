<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class UserRoleMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check() || auth()->user()->isAdmin()) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk user.');
        }
        return $next($request);
    }
}
