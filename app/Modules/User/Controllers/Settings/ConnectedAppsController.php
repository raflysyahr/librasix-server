<?php

namespace App\Modules\User\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Modules\User\Controllers\Auth\OAuthTokenController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ConnectedAppsController extends Controller
{
    /**
     * Daftar device (family) yang terhubung via OAuth mobile.
     */
    public function index()
    {
        $userId = Auth::id();

        $devices = DB::table('personal_access_tokens')
            ->where('tokenable_id', $userId)
            ->whereNotNull('oauth_family_id')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->get()
            ->groupBy('oauth_family_id')
            ->map(function ($tokens) {
                $first = $tokens->first();
                $latest = $tokens->sortByDesc('created_at')->first();

                return (object) [
                    'family_id'   => $first->oauth_family_id,
                    'device_info' => $first->device_info,
                    'created_at'  => $first->created_at,
                    'last_active' => $latest->updated_at,
                    'token_count' => $tokens->count(),
                ];
            })
            ->values();

        $totalTokens = DB::table('personal_access_tokens')
            ->where('tokenable_id', $userId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->count();

        return view('user.settings.connected-apps', compact('devices', 'totalTokens'));
    }

    /**
     * Cabut akses satu device (family).
     */
    public function revoke(Request $request, string $familyId)
    {
        $userId = Auth::id();

        // Pastikan family milik user ini (cegah revoke device orang lain)
        $owned = DB::table('personal_access_tokens')
            ->where('tokenable_id', $userId)
            ->where('oauth_family_id', $familyId)
            ->exists();

        if (!$owned) {
            abort(403, __('connected_apps_forbidden'));
        }

        (new OAuthTokenController())->revokeTokens('family', $userId, $familyId);

        return back()->with('success', __('connected_apps_revoked'));
    }

    /**
     * Cabut SEMUA device (emergency).
     */
    public function revokeAll(Request $request)
    {
        $userId = Auth::id();

        (new OAuthTokenController())->revokeTokens('all', $userId);

        return back()->with('success', __('connected_apps_revoked_all'));
    }
}
