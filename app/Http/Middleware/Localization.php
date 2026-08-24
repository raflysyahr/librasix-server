<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class Localization
{
    /**
     * Handle an incoming request.
     *
     * Menangani locale switching via:
     * 1. ?lang= query parameter (prioritas tertinggi)
     * 2. Session locale (dari /lang/{locale})
     * 3. Fallback ke APP_LOCALE dari .env
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $supportedLocales = array_keys(config('app.supported_locales', ['en' => [],'id' => []]));
            //['en', 'id'];

        // 1. Cek query parameter ?lang=
        if ($request->has('lang') && in_array($request->lang, $supportedLocales)) {
            $locale = $request->lang;
            Session::put('locale', $locale);
        }
        // 2. Cek session
        elseif (Session::has('locale') && in_array(Session::get('locale'), $supportedLocales)) {
            $locale = Session::get('locale');
        }
        // 3. Fallback ke default
        else {
            $locale = config('app.locale', 'en');
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
