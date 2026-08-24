<?php
namespace App\Modules\User\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Author;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\User\Models\Notification;
use App\Modules\User\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        try {
            DB::connection()->getPdo();
        } catch (\Exception $e) {
            return redirect('/setup');
        }

        $userCount = User::where('role', 'user')->count();
        $bookCount = Book::count();
        $loanCount = BookLoan::count();
        $listBookOverview = Book::with('author')->take(6)->get();
        $listBook = Book::with(['author', 'category'])->where('is_active', true)->latest()->take(12)->get();
        $listCategory = Category::take(6)->get();
        $listAuthor = Author::withCount('books')->orderByDesc('books_count')->take(6)->get();

        return view('home', compact("userCount", "bookCount", "loanCount", "listBook", "listCategory", "listAuthor", "listBookOverview"));
    }

    public function profile()
    {
        $user = Auth::user();
        return view('user.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name'     => 'required|string|max:100',
            'username' => 'nullable|string|max:50|alpha_dash|unique:users,username,' . $user->id,
            'phone'    => 'nullable|string|max:20',
            'address'  => 'nullable|string|max:500',
            'avatar'   => 'nullable|image|max:1024',
            'password' => 'nullable|min:8|confirmed',
        ]);

        $data = $request->only(['name', 'phone', 'address']);

        if ($request->filled('username') && $request->username !== $user->username) {
            $data['username'] = $request->username;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar) Storage::disk('public')->delete($user->avatar);
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return back()->with('success', __('profile_updated'));
    }

    public function markNotificationRead($id)
    {
        $notif = Notification::where('user_id', Auth::id())->findOrFail($id);
        $notif->update(['is_read' => true]);
        return back();
    }

    public function notifications()
    {
        $notifications = Auth::user()->notifications()->paginate(20);
        return view('user.notifications', compact('notifications'));
    }

    public function checkUsername(Request $request)
    {
        $username = $request->query('username');
        $currentUser = Auth::user();

        if (!$username) {
            return response()->json(['available' => false, 'message' => __('username_required')]);
        }

        if ($username === $currentUser->username) {
            return response()->json(['available' => 'same', 'message' => __('username_no_change')]);
        }

        $exists = User::where('username', $username)->exists();

        return response()->json([
            'available' => !$exists,
            'message' => $exists ? __('username_taken') : __('username_available')
        ]);
    }
}
