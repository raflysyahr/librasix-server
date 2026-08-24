<?php
namespace App\Modules\User\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\Catalog\Models\Book;
use App\Modules\User\Models\User;
use App\Modules\Loan\Models\LoanRequest;
use App\Modules\Loan\Models\Booking;
use App\Modules\Review\Models\Review;
use App\Modules\User\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use DB;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    public function dashboard()
    {
        app(\App\Modules\Loan\Controllers\LoanController::class)->updateOverdueStatus();

        $totalBooks = Book::count();
        $totalUsers = User::where('role', 'user')->count();
        $activeLoans = BookLoan::whereIn('status', ['active', 'overdue'])->count();
        $overdueLoans = BookLoan::where('status', 'overdue')->count();
        $pendingRequests = LoanRequest::where('status', 'pending')->count();
        $bookingCount = Booking::whereIn('status', ['waiting', 'active'])->count();
        $returnedFines = BookLoan::where('status', 'returned')
            ->where('fine_paid', false)
            ->where('fine_amount', '>', 0)
            ->sum('fine_amount');

        $overdueForFines = BookLoan::whereIn('status', ['active', 'overdue'])
            ->where('due_date', '<', today())
            ->with('book')
            ->get();

        $overdueFines = 0;
        foreach ($overdueForFines as $loan) {
            $daysLate = $loan->due_date->diffInDays(today());
            $overdueFines += $daysLate * ($loan->book->late_fee_per_day ?? 1000);
        }

        $totalFinesUnpaid = $returnedFines + $overdueFines;

        $overdueAlerts = BookLoan::with(['user', 'book'])
            ->where('status', 'overdue')
            ->orderBy('due_date')
            ->take(5)
            ->get();

        $dueTodayAlerts = BookLoan::with(['user', 'book'])
            ->where('status', 'active')
            ->whereDate('due_date', today())
            ->get();

        $monthlyData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthlyData[] = [
                'month' => $month->format('M Y'),
                'count' => BookLoan::whereYear('loan_date', $month->year)
                    ->whereMonth('loan_date', $month->month)
                    ->count(),
            ];
        }

        $recentLoans = BookLoan::with(['user', 'book'])
            ->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalBooks', 'totalUsers', 'activeLoans', 'overdueLoans',
            'pendingRequests', 'bookingCount', 'totalFinesUnpaid', 'overdueAlerts', 'dueTodayAlerts',
            'monthlyData', 'recentLoans'
        ));
    }

    public function userStats(User $user)
    {
        $totalLoans = $user->loans()->count();
        $completedLoans = $user->loans()
            ->where('status', 'returned')
            ->count();
        $returnedOnTime = $user->loans()->where('status', 'returned')
            ->whereColumn('return_date', '<=', 'due_date')->count();
        $lateReturns = $user->loans()->where('fine_amount', '>', 0)->count();
        $totalFinesPaid = $user->loans()->where('fine_paid', true)->sum('fine_amount');
        $totalFinesUnpaid = $user->loans()->where('fine_paid', false)->sum('fine_amount');

        $monthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthlyData[] = [
                'month' => $month->format('M'),
                'count' => $user->loans()->whereYear('loan_date', $month->year)
                    ->whereMonth('loan_date', $month->month)->count(),
            ];
        }

        $loanHistory = $user->loans()->with('book.author')->latest()->paginate(10);

        return view('admin.users.stats', compact(
            'user', 'totalLoans', 'returnedOnTime', 'lateReturns',
            'totalFinesPaid', 'totalFinesUnpaid', 'monthlyData', 'loanHistory', 'completedLoans'
        ));
    }

    public function users(Request $request)
    {
        $query = User::query()->where('role', 'user');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $users = $query->withCount(['loans', 'activeLoans', 'overdueLoans'])
                       ->latest()
                       ->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function adminReviews(Request $request)
    {
        $query = Review::with(['user', 'book.author'])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('book', fn($b) => $b->where('title', 'like', "%{$search}%"))
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%")
                                                   ->orWhere('username', 'like', "%{$search}%"));
            });
        }

        if ($request->filter === 'flagged') {
            $query->where('is_flagged', true);
        } elseif ($request->filter === 'normal') {
            $query->where('is_flagged', false);
        }

        $reviews      = $query->paginate(20)->withQueryString();
        $totalReviews = Review::count();

        return view('admin.reviews.index', compact('reviews', 'totalReviews'));
    }

    public function profile()
    {
        $admin = auth()->user();
        $totalBooks = Book::count();
        $totalUsers = User::where('role', 'user')->count();
        $totalLoans = BookLoan::count();

        return view('admin.profile', compact('admin', 'totalBooks', 'totalUsers', 'totalLoans'));
    }

    public function updateProfile(Request $request)
    {
        $admin = auth()->user();

        $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'nullable|string|max:50|alpha_dash|unique:users,username,' . $admin->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'avatar' => 'nullable|image|max:1024',
            'old_password' => 'nullable|required_with:new_password|string',
            'new_password' => 'nullable|min:8|different:old_password',
        ]);

        $data = $request->only(['name', 'phone', 'address']);

        if ($request->filled('username') && $request->username !== $admin->username) {
            $data['username'] = $request->username;
        }

        if ($request->hasFile('avatar')) {
            if ($admin->avatar) {
                Storage::disk('public')->delete($admin->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        if ($request->filled('new_password')) {
            if (!Hash::check($request->old_password, $admin->password)) {
                Log::error("Old password incorrect");
                return back()->with("error", __('current_password_incorrect'));
            }
            $data['password'] = Hash::make($request->new_password);
            Log::info("Password correct");
        }

        Log::info("Update profile");
        $admin->update($data);

        return back()->with('success', __('profile_updated'));
    }

    public function checkUsername(Request $request)
    {
        $username = $request->query('username');
        $currentAdmin = auth()->user();

        if (!$username) {
            return response()->json(['available' => false, 'message' => __('username_required')]);
        }

        if ($username === $currentAdmin->username) {
            return response()->json(['available' => 'same', 'message' => __('username_no_change')]);
        }

        $exists = User::where('username', $username)->exists();

        return response()->json([
            'available' => !$exists,
            'message' => $exists ? __('username_taken') : __('username_available')
        ]);
    }

    public function notifications()
    {
        $notifications = auth()->user()->notifications()->paginate(20);
        return view('admin.notifications', compact('notifications'));
    }

    public function markNotificationRead($id)
    {
        $notif = Notification::where('user_id', auth()->id())->findOrFail($id);
        $notif->update(['is_read' => true]);
        return back();
    }
}
