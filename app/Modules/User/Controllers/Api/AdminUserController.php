<?php

namespace App\Modules\User\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\User\Controllers\Auth\OAuthTokenController;
use App\Modules\User\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    /**
     * GET /api/admin/users
     * Filter: search (name/email/username), role
     */
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->withCount(['loans', 'activeLoans', 'overdueLoans'])
                       ->latest()
                       ->paginate($request->integer('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/admin/users/{user}
     */
    public function show(User $user)
    {
        $user->loadCount(['loans', 'activeLoans', 'overdueLoans']);

        $wallet = $user->wallet;
        $recentLoans = $user->loans()
            ->with('book:id,title,isbn')
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->toDateTimeString(),
                'loans_count' => $user->loans_count,
                'active_loans_count' => $user->active_loans_count,
                'overdue_loans_count' => $user->overdue_loans_count,
                'wallet' => $wallet ? [
                    'balance' => $wallet->balance,
                    'deposit' => $wallet->deposit,
                ] : null,
                'recent_loans' => $recentLoans,
            ],
        ]);
    }

    /**
     * POST /api/admin/users/{user}/revoke-devices
     * Admin force-logout semua device mobile user (poin future-need Step 6).
     */
    public function revokeDevices(User $user)
    {
        $deleted = (new OAuthTokenController())->revokeTokens('all', $user->id);

        return response()->json([
            'success' => true,
            'data' => [
                'revoked_count' => $deleted,
                'message' => "{$deleted} sesi device telah dicabut untuk user {$user->name}.",
            ],
        ]);
    }
}
