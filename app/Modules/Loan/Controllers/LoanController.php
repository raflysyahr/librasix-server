<?php

namespace App\Modules\Loan\Controllers;

use App\Modules\Loan\Models\BookLoan;
use App\Modules\Catalog\Models\Book;
use App\Modules\Loan\Models\Booking;
use App\Modules\Loan\Models\LoanRequest;
use App\Modules\User\Models\Notification;
use App\Modules\Loan\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Modules\Payment\Models\WalletTransaction;
use Barryvdh\DomPDF\Facades\Pdf;
use App\Modules\Loan\Models\LoanQrVerification;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
class LoanController extends \App\Http\Controllers\Controller {
    public function userDashboard()
    {
        $user = Auth::user();

        $activeLoans = BookLoan::with('book.author')
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'overdue'])
            ->orderBy('due_date')
            ->get();

        $bookings = Booking::with('book')
            ->where('user_id', $user->id)
            ->whereIn('status', ['waiting', 'active'])
            ->orderBy('created_at', 'desc')
            ->get();

        $loansWithBookmark = $activeLoans->filter(fn($loan) => $loan->current_page > 0);

        $wishlists = Wishlist::where('user_id', $user->id)->count();

        $stats = [
            'totalLoans' => $activeLoans->count(),
            'overdue' => $activeLoans->where('status', 'overdue')->count(),
            'totalBookings' => $bookings->count(),
            'totalBookmarks' => $loansWithBookmark->count(),
            'totalWishlist' => $wishlists,
        ];

        $wishlists = Wishlist::with('book.author')
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $user->load('wallet');

        return view('user.dashboard', compact('activeLoans', 'bookings', 'loansWithBookmark', 'stats', 'wishlists'));
    }

    public function myWishlist()
    {
        $wishlists = Wishlist::with('book.author', 'book.category')
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(12);

        return view('user.wishlist', compact('wishlists'));
    }

    public function addToWishlist(Book $book)
    {
        $exists = Wishlist::where('user_id', Auth::id())
            ->where('book_id', $book->id)
            ->exists();

        if ($exists) {
            return back()->with('error', __('book_already_in_wishlist'));
        }

        Wishlist::create([
            'user_id' => Auth::id(),
            'book_id' => $book->id,
        ]);

        return back()->with('success', __('book_added_to_wishlist'));
    }

    public function removeFromWishlist(Wishlist $wishlist)
    {
        if ($wishlist->user_id !== Auth::id()) {
            return back()->with('error', __('unauthorized'));
        }

        $wishlist->delete();

        return back()->with('success', __('book_removed_from_wishlist'));
    }

    public function myLoans()
    {
        $user = Auth::user();

        $activeLoans = BookLoan::with('book.author', 'book.publisher')
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'overdue'])
            ->orderBy('due_date')
            ->get();

        $pendingLoans = LoanRequest::with('book.author')
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();

        $loansByAuthor = $activeLoans->groupBy(fn($loan) => $loan->book->author->name);

        $historyLoans = BookLoan::with('book.author')
            ->where('user_id', $user->id)
            ->where('status', 'returned')
            ->latest()
            ->paginate(10);

        $returnedFines = BookLoan::where('user_id', $user->id)
            ->where('status', 'returned')
            ->where('fine_paid', false)
            ->where('fine_amount', '>', 0)
            ->sum('fine_amount');

        $overdueFines = $activeLoans
            ->filter(fn($loan) => $loan->due_date->lt(today()))
            ->sum(fn($loan) => $loan->due_date->diffInDays(today()) * ($loan->book->late_fee_per_day ?? 1000));

        $totalFines = $returnedFines + $overdueFines;

        $bookIdsWithQueue = Booking::whereIn('book_id', $activeLoans->pluck('book_id'))
            ->where('status', 'waiting')
            ->pluck('book_id')
            ->unique()
            ->flip();

        return view('user.loans', compact(
            'activeLoans',
            'pendingLoans',
            'loansByAuthor',
            'historyLoans',
            'totalFines',
            'bookIdsWithQueue',
        ));
    }

    public function showLoan(BookLoan $loan)
    {
        if ($loan->user_id !== Auth::id()) {
            abort(403);
        }

        $loan->load('book.author', 'book.publisher', 'book.category');

        $queueCount = Booking::where('book_id', $loan->book_id)
            ->where('status', 'waiting')
            ->count();

        $canExtend = $loan->canExtend();
        $hasQueue  = $queueCount > 0;

        $totalPages = $loan->total_pages ?? $loan->book->total_pages ?? 0;
        $currentPage = $loan->current_page ?? 0;
        $progressPercent = $totalPages > 0 ? min(100, round(($currentPage / $totalPages) * 100)) : 0;

        $qr = $loan->generateQrToken();
        $qrUrl = $qr['url'];
        $qrExpiry = $qr['expiry'];
        $qrConsumed = $qr['consumed'] ?? false;

        // Kalau loan butuh deposit tapi belum lunas → QR di-lock:
        // data QR diganti teks peringatan, gambar di-blur.
        $depositLocked = $loan->requiresDeposit() && ! $loan->isDepositPaid();
        $qrContent = $depositLocked ? __('qr_deposit_locked') : $qrUrl;

        return view('user.loan-detail', compact(
            'loan',
            'canExtend',
            'hasQueue',
            'queueCount',
            'totalPages',
            'currentPage',
            'progressPercent',
            'qrUrl',
            'qrExpiry',
            'qrConsumed',
            'depositLocked',
            'qrContent',
        ));
    }

    public function verifyLoanQrScanner(Request $request)
    {
        // Auth dihandle middleware: auth:sanctum + scanner.api (bearer token
        // dengan ability literal 'admin' — token milik akun admin). CSRF di-exclude di bootstrap.

        $request->validate([
            'token' => 'required|string|max:255',
        ]);
        // QR berisi "LOAN_ID.TOKEN" (bundled, tanpa host/path)
        $raw = $request->input('token');
        if (! str_contains($raw, '.')) {
            return response()->json(['valid' => false, 'message' => 'Format QR tidak valid'], 403);
        }
        [$loanId, $rawToken] = explode('.', $raw, 2);

        $hash = hash('sha256', $rawToken);

        $qr = LoanQrVerification::where('loan_id', $loanId)
            ->where('token_hash', $hash)
            ->where('used', false)
            ->where('token_expiry', '>', now())
            ->first();

        if (! $qr) {
            return response()->json([
                'valid'   => false,
                'message' => 'QR token tidak valid atau sudah expired',
            ], 403);
        }

        $loan = BookLoan::findOrFail($qr->loan_id);

        $qr->update(['used' => true]);

        // Scan awal: user mengambil buku di pintu → catat pickup_at (sekali saja)
        if (! $loan->pickup_at) {
            $loan->update(['pickup_at' => now()]);
        } elseif (! in_array($loan->status, ['returned', 'lost'])) {
            // Scan akhir: user mengembalikan buku di pintu → return_date terisi
            // (deposit otomatis di-refund via returnLoan())
            return $this->returnLoan($request, $loan);
        }

        Log::info('Loan QR verified by scanner', [
            'loan_id'    => $loan->id,
            'qr_id'      => $qr->id,
            'scanner_user_id' => $request->user()?->id,
            'verified_at'=> now(),
        ]);

        return response()->json([
            'valid'     => true,
            'loan_code' => $loan->loan_code,
            'message'   => 'QR verifikasi kepemilikan pinjaman success',
        ]);
    }

    public function myBookings()
    {
        $bookings = Booking::with('book')
            ->where('user_id', Auth::id())
            ->whereIn('status', ['waiting', 'active'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('user.bookings', compact('bookings'));
    }

    public function requestLoan(Request $request, Book $book)
    {
        $user = Auth::user();

        if ($book->risk_level === 'high' && !$user->phone_verified) {
            return redirect()->route('user.phone-verify')->with('error', __('must_verify_phone_for_rare'));
        }

        try {
            DB::transaction(function () use ($user, $book) {
                $freshBook = Book::lockForUpdate()->find($book->id);

                // ─── STEP 1: Expire booking lama ───
                Booking::expireOldActiveBookings();

                // ─── STEP 2: Cek apakah booking user ini sudah expired ───
                $checkExpired = Booking::where('user_id', $user->id)
                    ->where('book_id', $freshBook->id)
                    ->where('status', 'expired')
                    ->first();

                if ($checkExpired) {
                    throw new \Exception(__('booking_expired'));
                }

                // ─── STEP 3: Cek apakah user sendiri punya booking 'active' ───
                $userActive = Booking::where('user_id', $user->id)
                    ->where('book_id', $freshBook->id)
                    ->where('status', 'active')
                    ->first();

                \Log::info('[LOAN DEBUG] user active booking:', [
                    'user_id' => $user->id,
                    'book_id' => $freshBook->id,
                    'userActive' => $userActive?->id,
                ]);

                if ($userActive) {
                    $userActive->update(['status' => 'completed']);

                } else {
                    // ─── STEP 4: Cek apakah ada booking 'active' dari user LAIN ───
                    $otherActive = Booking::where('book_id', $freshBook->id)
                        ->where('status', 'active')
                        ->exists();

                    if ($otherActive) {
                        throw new \Exception(__('this_book_is_prioritized_for_booking_users_please_make_a_booking_or_wait_until_the_booking_is_complete'));
                    }

                    // ─── STEP 5: Tidak ada 'active' sama sekali → cek queue 'waiting' ───
                    $firstWaiting = Booking::where('book_id', $freshBook->id)
                        ->where('status', 'waiting')
                        ->orderBy('created_at')
                        ->first();

                    if ($firstWaiting) {
                        $firstWaiting->update([
                            'status'       => 'active',
                            'activated_at' => now(),
                            'expires_at'   => now()->addHour(),
                        ]);

                        Notification::create([
                            'user_id'    => $firstWaiting->user_id,
                            'title'      => __('booking_active_title'),
                            'message'    => __('booking_active_message', ['title' => $freshBook->title]),
                            'type'       => 'warning',
                            'icon'       => 'clock',
                            'action_url' => route('user.bookings'),
                        ]);

                        if ($firstWaiting->user_id !== $user->id) {
                            Booking::where('user_id', $user->id)
                                ->where('book_id', $freshBook->id)
                                ->where('status', 'waiting')
                                ->delete();

                            throw new \Exception(__('queue_promoted_to_another'));
                        }

                        $firstWaiting->update(['status' => 'completed']);
                    }

                    // ─── STEP 6: Cek stok ───
                    if (!$freshBook->isAvailable()) {
                        throw new \Exception(__('stock_empty_please_booking'));
                    }
                }

                // ─── STEP 7: Cek duplicate LoanRequest pending ───
                $existing = LoanRequest::where('user_id', $user->id)
                    ->where('book_id', $freshBook->id)
                    ->where('status', 'pending')
                    ->exists();

                if ($existing) {
                    throw new \Exception(__('already_submitted_loan_request'));
                }

                // ─── STEP 8: Buat LoanRequest ───
                LoanRequest::create([
                    'user_id' => $user->id,
                    'book_id' => $freshBook->id,
                    'status'  => 'pending',
                ]);

                // ─── STEP 9: Hapus booking 'waiting' orphan milik user ini ───
                Booking::where('user_id', $user->id)
                    ->where('book_id', $freshBook->id)
                    ->where('status', 'waiting')
                    ->delete();
            });

            return back()->with('success', __('loan_request_submitted'));

        } catch (\Exception $e) {
            Log::error('Loan request failed: ' . $e->getMessage());
            return back()->with('error', __('operation_failed'));
        }
    }

    public function bookLoan(Request $request, Book $book)
    {
        $user = Auth::user();

        \Log::info('[BOOKING DEBUG] bookLoan called', [
            'user_id'              => $user->id,
            'book_id'              => $book->id,
            'book_available_stock' => $book->available_stock,
        ]);

        if ($book->risk_level === 'high' && !$user->phone_verified) {
            return redirect()->route('user.phone-verify')
                ->with('error', __('must_verify_phone_for_rare_books'));
        }

        try {
            DB::transaction(function () use ($user, $book) {
                $freshBook = Book::lockForUpdate()->find($book->id);

                Booking::expireOldActiveBookings();

                $existingBookings = Booking::where('user_id', $user->id)
                    ->where('book_id', $freshBook->id)
                    ->get();

                $activeOrWaiting = $existingBookings->whereIn('status', ['waiting', 'active'])->first();

                if ($activeOrWaiting) {
                    if ($activeOrWaiting->status === 'active') {
                        throw new \Exception(__('already_have_active_booking'));
                    }
                    throw new \Exception(__('already_booked_this_book_v2'));
                }

                $nonCompletedCancelled = $existingBookings->whereNotIn('status', ['completed', 'cancelled']);
                if ($nonCompletedCancelled->count() > 0) {
                    throw new \Exception(__('unfinished_booking_contact_admin'));
                }

                $oldBookings = $existingBookings->whereIn('status', ['completed', 'cancelled'])->pluck('id');
                if ($oldBookings->count() > 0) {
                    Booking::whereIn('id', $oldBookings)->delete();
                }

                $hasActive = Booking::where('book_id', $freshBook->id)->where('status', 'active')->exists();
                $hasQueue = Booking::where('book_id', $freshBook->id)->where('status', 'waiting')->exists();

                if ($freshBook->isAvailable()) {
                    if ($hasActive || $hasQueue) {
                        if (!$hasActive && $hasQueue) {
                            $firstWaiting = Booking::where('book_id', $freshBook->id)
                                ->where('status', 'waiting')
                                ->orderBy('created_at')
                                ->first();

                            $firstWaiting->update([
                                'status'       => 'active',
                                'activated_at' => now(),
                                'expires_at'   => now()->addHour(),
                            ]);

                            Notification::create([
                                'user_id'    => $firstWaiting->user_id,
                                'title'      => __('booking_active_title'),
                                'message'    => __('booking_active_message', ['title' => $freshBook->title]),
                                'type'       => 'warning',
                                'icon'       => 'clock',
                                'action_url' => route('user.bookings'),
                            ]);
                        }
                        // kalau sudah ada active → user ini sudah pegang booking (cek di bawah)
                    } else {
                        // Tersedia & gak ada antrian → langsung activasi booking user ini
                        $booking->update([
                            'status'       => 'active',
                            'activated_at' => now(),
                            'expires_at'   => now()->addHour(),
                        ]);

                        Notification::create([
                            'user_id'    => $user->id,
                            'title'      => __('booking_active_title'),
                            'message'    => __('booking_active_message', ['title' => $freshBook->title]),
                            'type'       => 'warning',
                            'icon'       => 'clock',
                            'action_url' => route('user.bookings'),
                        ]);
                    }
                }

                $duplicateCheck = Booking::where('user_id', $user->id)
                    ->where('book_id', $freshBook->id)
                    ->whereIn('status', ['waiting', 'active'])
                    ->exists();

                if ($duplicateCheck) {
                    throw new \Exception(__('already_booked_this_book'));
                }

                $booking = Booking::create([
                    'user_id' => $user->id,
                    'book_id' => $freshBook->id,
                    'status'  => 'waiting',
                ]);

                Notification::create([
                    'user_id'    => $user->id,
                    'title'      => __('entered_queue_title'),
                    'message'    => __('entered_queue_message', ['title' => $freshBook->title]),
                    'type'       => 'success',
                    'icon'       => 'clock',
                    'action_url' => route('user.bookings'),
                ]);
            });

            return back()->with('success', __('entered_booking_queue'));

        } catch (\Exception $e) {
            Log::error('Booking/queue failed: ' . $e->getMessage());
            return back()->with('error', __('operation_failed'));
        }
    }

    public function cancelBooking(Booking $booking)
    {
        try {
            $hasQueue = DB::transaction(function () use ($booking) {
                $freshBooking = Booking::lockForUpdate()->findOrFail($booking->id);

                if ($freshBooking->status !== 'active') {
                    throw new \Exception(__('only_active_can_be_cancelled'));
                }

                $bookId = $freshBooking->book_id;

                $freshBooking->update(['status' => 'cancelled']);

                $nextWaiting = Booking::where('book_id', $bookId)
                    ->where('status', 'waiting')
                    ->orderBy('created_at')
                    ->first();

                if ($nextWaiting) {
                    $nextWaiting->update([
                        'status'       => 'active',
                        'activated_at' => now(),
                        'expires_at'   => now()->addHour(),
                    ]);

                    Notification::create([
                        'user_id'    => $nextWaiting->user_id,
                        'title'      => __('booking_active_title'),
                        'message'    => __('booking_available_message'),
                        'type'       => 'warning',
                        'icon'       => 'clock',
                        'action_url' => route('user.bookings'),
                    ]);
                }

                return $nextWaiting ? true : false;
            });

            return back()->with('success', __('booking_cancelled') .
                ($hasQueue ? ' ' . __('queue_promoted') : ' ' . __('no_queue_remaining')));

        } catch (\Exception $e) {
            Log::error('Cancel booking failed: ' . $e->getMessage());
            return back()->with('error', __('operation_failed'));
        }
    }

    public function cancelLoanRequest(Book $book)
    {
        $user = Auth::user();

        try {
            DB::transaction(function () use ($user, $book) {
                $loanRequest = LoanRequest::where('user_id', $user->id)
                    ->where('book_id', $book->id)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();

                if (!$loanRequest) {
                    throw new \Exception(__('request_not_found'));
                }

                $loanRequest->update(['status' => 'cancelled']);
            });

            return back()->with('success', __('loan_request_cancelled'));

        } catch (\Exception $e) {
            Log::error('Cancel loan request failed: ' . $e->getMessage());
            return back()->with('error', __('operation_failed'));
        }
    }

    // ─── Admin methods ───

    public function adminLoans(Request $request)
    {
        $overdueCount = BookLoan::where('status', 'overdue')->count();
        $dueTodayCount = BookLoan::whereIn('status', ['active'])
            ->whereDate('due_date', today())->count();

        return view('admin.loans.index', compact('overdueCount', 'dueTodayCount'));
    }

    public function adminBookings(Request $request)
    {
        $query = Booking::with(['user', 'book']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $bookings = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.bookings.index', compact('bookings'));
    }

    public function adminCancelBooking(Booking $booking)
    {
        try {
            DB::transaction(function () use ($booking) {
                $freshBooking = Booking::lockForUpdate()->find($booking->id);

                if (!in_array($freshBooking->status, ['waiting', 'active'])) {
                    throw new \Exception(__('booking_cannot_be_cancelled'));
                }

                $wasActive = $freshBooking->status === 'active';
                $bookId = $freshBooking->book_id;

                $freshBooking->update(['status' => 'cancelled']);

                if ($wasActive) {
                    $book = Book::lockForUpdate()->find($bookId);

                    $activeCount = Booking::where('book_id', $bookId)
                        ->where('status', 'active')
                        ->count();

                    $stock = $book->available_stock;
                    if ($stock > $activeCount) {
                        Booking::activateNextInQueue($bookId, 1);
                    }
                }
            });

            return back()->with('success', __('booking_cancelled_notif'));

        } catch (\Exception $e) {
            Log::error('Admin cancel booking failed: ' . $e->getMessage());
            return back()->with('error', __('operation_failed'));
        }
    }

    public function fines(Request $request)
    {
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

        $query = BookLoan::with(['user', 'book.author'])
            ->where(function($q) {
                $q->where('fine_amount', '>', 0)
                  ->orWhere(function($q2) {
                      $q2->whereIn('status', ['active', 'overdue'])
                         ->where('due_date', '<', today());
                  });
            });

        if ($request->user_name) {
            $query->whereHas('user', fn($q) => $q->where('name', 'like', '%' . $request->user_name . '%'));
        }

        if ($request->status === 'paid') {
            $query->where('fine_paid', true);
        } elseif ($request->status === 'unpaid') {
            $query->where(function($q) {
                $q->where('fine_paid', false);
            });
        }

        $fines = $query->latest()->paginate(20);

        return view('admin.loans.fines', compact('fines', 'totalFinesUnpaid'));
    }

    public function adminRequests(Request $request)
    {
        $pendingRequests = LoanRequest::with(['user', 'book.author'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $processedRequests = LoanRequest::with(['user', 'book'])
            ->whereIn('status', ['approved', 'rejected'])
            ->latest()
            ->take(10)
            ->get();

        $overdueCount = BookLoan::where('status', 'overdue')->count();
        $dueTodayCount = BookLoan::whereIn('status', ['active'])
            ->whereDate('due_date', today())->count();

        return view('admin.loans.requests', compact('pendingRequests', 'processedRequests', 'overdueCount', 'dueTodayCount'));
    }

    public function approveLoan(LoanRequest $loanRequest)
    {
        try {
            $depositCode = null;

            DB::transaction(function () use ($loanRequest, &$depositCode) {
                $book = Book::lockForUpdate()->find($loanRequest->book_id);
                $user = $loanRequest->user;

                if (!$book->isAvailable()) {
                    throw new \Exception(__('book_stock_empty'));
                }

                $activeLoans = BookLoan::where('user_id', $user->id)
                    ->whereIn('status', ['active', 'overdue'])
                    ->with('book')
                    ->get();

                $highRiskLoans   = $activeLoans->filter(fn($loan) => $loan->book->risk_level === 'high')->count();
                $mediumRiskLoans = $activeLoans->filter(fn($loan) => $loan->book->risk_level === 'medium')->count();
                $otherLoans      = $activeLoans->filter(fn($loan) => $loan->book->risk_level === 'low')->count();

                if ($book->risk_level === 'high' && $highRiskLoans >= 1) {
                    throw new \Exception(__('high_risk_book_limit_reached'));
                }

                if ($book->risk_level === 'medium' && $mediumRiskLoans >= 2) {
                    throw new \Exception(__('medium_risk_book_limit_reached'));
                }

                $totalActive = $highRiskLoans + $mediumRiskLoans + $otherLoans;
                if ($book->risk_level === 'low' && $totalActive >= 10) {
                    throw new \Exception(__('total_loan_limit_reached'));
                }

                $loanData = [
                    'loan_code'          => BookLoan::generateCode(),
                    'user_id'            => $loanRequest->user_id,
                    'book_id'            => $loanRequest->book_id,
                    'loan_date'          => today(),
                    'due_date'           => today()->addDays(7),
                    'status'             => 'active',
                    'loan_duration_days' => 7,
                    'total_pages'        => $book->total_pages ?? 0,
                ];

                if ($book->requiresDeposit()) {
                    $loanData['deposit_amount'] = $book->deposit_amount;
                    $loanData['deposit_status'] = 'pending';
                }

                $loan = BookLoan::create($loanData);

                if ($book->requiresDeposit()) {
                    $loanRequest->update(['status' => 'approved']);

                    $this->cleanupUserBooking($loanRequest->user_id, $book->id);

                    Notification::create([
                        'user_id'    => $loanRequest->user_id,
                        'title'      => __('deposit_required_title'),
                        'message'    => __('deposit_required_message', [
                            'title'  => $book->title,
                            'amount' => number_format($book->deposit_amount, 0, ',', '.'),
                        ]),
                        'type'       => 'warning',
                        'icon'       => 'currency-dollar',
                        'action_url' => route('user.loans'),
                    ]);
                } else {
                    $book->decrement('available_stock');
                    $loanRequest->update(['status' => 'approved']);

                    $this->cleanupUserBooking($loanRequest->user_id, $book->id);

                    Notification::create([
                        'user_id'    => $loanRequest->user_id,
                        'title'      => __('loan_approved_title'),
                        'message'    => __('loan_approved_message', [
                            'title' => $book->title,
                            'date'  => $loan->due_date->format('d M Y'),
                        ]),
                        'type'       => 'success',
                        'icon'       => 'check-circle',
                        'action_url' => route('user.loans'),
                    ]);
                }
            });

            if ($depositCode) {
                return back()->with('warning', __('loan_approved_pay_deposit', ['code' => $depositCode]));
            }

            return back()->with('success', __('loan_approved'));

        } catch (\Exception $e) {
            Log::error('Loan approval failed: ' . $e->getMessage());
            return back()->with('error', __('operation_failed'));
        }
    }

    public function returnLoan(Request $request, BookLoan $loan)
    {
        try {
            $result = DB::transaction(function () use ($request, $loan) {
                $freshLoan = BookLoan::lockForUpdate()->findOrFail($loan->id);

                if ($freshLoan->status === 'returned') {
                    throw new \Exception(__('book_already_returned'));
                }

                $returnDate = today();
                $fineAmount = 0;

                $book = Book::lockForUpdate()->find($freshLoan->book_id);

                if ($returnDate->gt($freshLoan->due_date)) {
                    $fineAmount = $freshLoan->calculateFine();
                }

                $loanData = [
                    'return_date' => $returnDate,
                    'status' => 'returned',
                    'fine_amount' => $fineAmount,
                ];

                $depositRefunded = false;
                $depositForfeited = false;

                $freshLoan->update($loanData);
                $book->increment('available_stock');

                if ($freshLoan->hasDeposit() && $freshLoan->isDepositPaid()) {
                    $wallet = $freshLoan->user->wallet()->lockForUpdate()->first();

                    $bookDamaged = $request->boolean('book_damaged', false);
                    $bookLost    = $request->boolean('book_lost', false);

                    if ($bookLost || $bookDamaged) {
                        $wallet->decrement('locked_balance', $freshLoan->deposit_amount);

                        WalletTransaction::create([
                            'user_id'     => $freshLoan->user_id,
                            'order_id'    => 'FORF-' . $freshLoan->id . '-' . time(),
                            'type'        => 'fine',
                            'amount'      => $freshLoan->deposit_amount,
                            'status'      => 'success',
                            'description' => 'Deposit hangus (' . ($bookLost ? 'buku hilang' : 'buku rusak') . '): ' . $freshLoan->book->title,
                        ]);

                        $freshLoan->forfeitDeposit();
                        $depositForfeited = true;

                    } elseif ($fineAmount > 0) {
                        $wallet->deductFine($freshLoan->deposit_amount, $fineAmount);

                        WalletTransaction::create([
                            'user_id'     => $freshLoan->user_id,
                            'order_id'    => 'FINE-' . $freshLoan->id . '-' . time(),
                            'type'        => 'fine',
                            'amount'      => $fineAmount,
                            'status'      => 'success',
                            'description' => 'Denda keterlambatan: ' . $freshLoan->book->title,
                        ]);

                        WalletTransaction::create([
                            'user_id'     => $freshLoan->user_id,
                            'order_id'    => 'UNLO-' . $freshLoan->id . '-' . time(),
                            'type'        => 'deposit_unlock',
                            'amount'      => $freshLoan->deposit_amount - $fineAmount,
                            'status'      => 'success',
                            'description' => 'Deposit dikembalikan (setelah denda): ' . $freshLoan->book->title,
                        ]);

                        $freshLoan->refundDeposit();
                        $depositRefunded = true;

                    } else {
                        $wallet->unlockBalance($freshLoan->deposit_amount);

                        WalletTransaction::create([
                            'user_id'     => $freshLoan->user_id,
                            'order_id'    => 'UNLO-' . $freshLoan->id . '-' . time(),
                            'type'        => 'deposit_unlock',
                            'amount'      => $freshLoan->deposit_amount,
                            'status'      => 'success',
                            'description' => 'Deposit dikembalikan penuh: ' . $freshLoan->book->title,
                        ]);

                        $freshLoan->refundDeposit();
                        $depositRefunded = true;
                    }
                }

                $activeBookings = Booking::where('book_id', $book->id)->where('status', 'active')->count();
                $availableStock = $book->available_stock;

                if ($availableStock > $activeBookings) {
                    $slotsToActivate = $availableStock - $activeBookings;
                    Booking::activateNextInQueue($book->id, $slotsToActivate);
                }

                return compact('depositRefunded', 'depositForfeited', 'fineAmount', 'book');
            });

            extract($result);

            if ($depositForfeited) {
                Notification::create([
                    'user_id' => $loan->user_id,
                    'title' => __('deposit_not_refunded_title'),
                    'message' => __('deposit_not_refunded_message', ['title' => $book->title, 'amount' => number_format($loan->deposit_amount, 0, ',', '.')]),
                    'type' => 'error',
                    'icon' => 'exclamation-triangle',
                ]);
            } elseif ($depositRefunded) {
                Notification::create([
                    'user_id' => $loan->user_id,
                    'title' => __('deposit_refunded_title'),
                    'message' => __('deposit_refunded_message', ['title' => $book->title, 'amount' => number_format($loan->deposit_amount, 0, ',', '.')]),
                    'type' => 'success',
                    'icon' => 'check-circle',
                ]);
            } elseif ($fineAmount > 0) {
                Notification::create([
                    'user_id' => $loan->user_id,
                    'title' => __('late_fine_title'),
                    'message' => __('late_fine_message', ['title' => $book->title, 'amount' => number_format($fineAmount, 0, ',', '.')]),
                    'type' => 'warning',
                    'icon' => 'exclamation-circle',
                ]);
            }

            $msg = __('book_returned');
            if ($depositRefunded) $msg .= ' ' . __('deposit_refunded');
            if ($depositForfeited) $msg .= ' ' . __('deposit_not_refunded');

            return back()->with('success', $msg);

        } catch (\Exception $e) {
            Log::error('Return loan failed: ' . $e->getMessage());
            return back()->with('error', __('operation_failed'));
        }
    }

    public function updateOverdueStatus()
    {
        BookLoan::where('status', 'active')
            ->where('due_date', '<', today())
            ->update(['status' => 'overdue']);
    }

    public function rejectLoan(LoanRequest $loanRequest)
    {
        try {
            DB::transaction(function () use ($loanRequest) {
                $freshRequest = LoanRequest::lockForUpdate()->findOrFail($loanRequest->id);
                if ($freshRequest->status !== 'pending') {
                    throw new \Exception(__('request_already_processed'));
                }
                $book = $freshRequest->book;
                $freshRequest->update(['status' => 'rejected']);
                Notification::create([
                    'user_id' => $freshRequest->user_id,
                    'title' => __('loan_rejected_title'),
                    'message' => __('loan_rejected_message', ['title' => $book->title]),
                    'type' => 'error',
                    'icon' => 'x-circle',
                ]);
            });
            return back()->with('success', __('loan_request_rejected'));
        } catch (\Exception $e) {
            Log::error('Reject loan failed: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function payFine(BookLoan $loan)
    {
        try {
            DB::transaction(function () use ($loan) {
                $freshLoan = BookLoan::lockForUpdate()->findOrFail($loan->id);

                // DOMPET OWNER LOAN (bukan admin yg klik) — denda dibayar dari saldo pemilik loan
                $wallet = $freshLoan->user->wallet()->lockForUpdate()->first();

                if (!$wallet) {
                    throw new \Exception('Wallet tidak ditemukan');
                }

                if ($freshLoan->fine_amount <= 0 || $freshLoan->fine_paid) {
                    throw new \Exception(__('no_fines'));
                }

                if (!$wallet->isBalanceSufficient($freshLoan->fine_amount)) {
                    throw new \Exception('Saldo tidak cukup untuk membayar denda');
                }

                $wallet->decrement('balance', $freshLoan->fine_amount);

                WalletTransaction::create([
                    'user_id'     => $freshLoan->user_id,   // owner loan, bukan admin
                    'order_id'    => 'FINE-PAY-' . $freshLoan->id . '-' . time(),
                    'type'        => 'fine',
                    'amount'      => $freshLoan->fine_amount,
                    'status'      => 'success',
                    'description' => 'Bayar denda: ' . $freshLoan->book->title,
                ]);

                $freshLoan->update(['fine_paid' => true]);
            });

            return back()->with('success', __('fine_marked_paid'));

        } catch (\Exception $e) {
            Log::error('Pay fine failed: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function payFineUser(BookLoan $loan)
    {
        try {
            DB::transaction(function () use ($loan) {
                $freshLoan = BookLoan::lockForUpdate()->findOrFail($loan->id);

                if ($freshLoan->user_id !== Auth::id()) {
                    throw new \Exception(__('unauthorized'));
                }

                $wallet = Auth::user()->wallet()->lockForUpdate()->first();

                if (!$wallet) {
                    throw new \Exception('Wallet tidak ditemukan');
                }

                if ($freshLoan->fine_amount <= 0 || $freshLoan->fine_paid) {
                    throw new \Exception(__('no_fines'));
                }

                if (!$wallet->isBalanceSufficient($freshLoan->fine_amount)) {
                    throw new \Exception('Saldo tidak cukup untuk membayar denda');
                }

                $wallet->decrement('balance', $freshLoan->fine_amount);

                WalletTransaction::create([
                    'user_id'     => Auth::id(),
                    'order_id'    => 'FINE-PAY-' . $freshLoan->id . '-' . time(),
                    'type'        => 'fine',
                    'amount'      => $freshLoan->fine_amount,
                    'status'      => 'success',
                    'description' => 'Bayar denda: ' . $freshLoan->book->title,
                ]);

                $freshLoan->update(['fine_paid' => true]);
            });

            return back()->with('success', __('fine_marked_paid'));

        } catch (\Exception $e) {
            Log::error('Pay fine failed: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateBookmark(Request $request, BookLoan $loan)
    {
        if ($loan->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => __('unauthorized')], 403);
        }

        if ($loan->status === 'returned') {
            return response()->json(['success' => false, 'message' => __('loan_already_returned')], 400);
        }

        $maxPage = $loan->total_pages ?: $loan->book?->total_pages;

        if (is_null($maxPage) || $maxPage < 1) {
            return response()->json([
                'success' => false,
                'message' => __('total_pages_not_found')
            ], 422);
        }

        $request->validate([
            'current_page' => "required|integer|min:0|max:{$maxPage}",
            'notes'        => 'nullable|string|max:1000',
        ]);

        $loan->updateBookmark(
            $request->current_page,
            $request->notes
        );

        return response()->json([
            'success' => true,
            'message' => __('bookmark_updated'),
            'current_page' => $loan->current_page,
            'progress_percent' => $loan->progress_percent,
        ]);
    }

    public function extendLoan(BookLoan $loan)
    {
        try {
            DB::transaction(function () use ($loan) {
                $freshLoan = BookLoan::lockForUpdate()->findOrFail($loan->id);

                if ($freshLoan->user_id !== Auth::id()) {
                    throw new \Exception(__('unauthorized'));
                }

                if ($freshLoan->status === 'returned') {
                    throw new \Exception(__('loan_already_returned'));
                }

                if (!$freshLoan->canExtend()) {
                    throw new \Exception(__('cannot_extend'));
                }

                $freshLoan->extend();
            });

            return back()->with('success', __('loan_extended'));

        } catch (\Exception $e) {
            Log::error('Extend loan failed: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    public function payDeposit(Illuminate\Http\Request $request,BookLoan $loan)
    {
        try {
            DB::transaction(function () use ($loan) {
                $freshLoan = BookLoan::lockForUpdate()->findOrFail($loan->id);
                $book      = Book::lockForUpdate()->findOrFail($freshLoan->book_id);
                $wallet    = Auth::user()->wallet()->lockForUpdate()->first();

                if ($freshLoan->user_id !== Auth::id()) {
                    throw new \Exception(__('unauthorized'));
                }

                if (!$freshLoan->hasDeposit()) {
                    throw new \Exception(__('no_deposit_required'));
                }

                if ($freshLoan->isDepositPaid()) {
                    throw new \Exception(__('deposit_already_paid'));
                }

                if ($freshLoan->status === 'returned') {
                    throw new \Exception(__('loan_already_returned'));
                }

                if (!$wallet->isBalanceSufficient($freshLoan->deposit_amount)) {
                    throw new \Exception('Saldo wallet tidak cukup, silakan topup terlebih dahulu');
                }

                $wallet->lockBalance($freshLoan->deposit_amount);

                WalletTransaction::create([
                    'user_id'     => Auth::id(),
                    'order_id'    => 'DEP-' . $freshLoan->id . '-' . time(),
                    'type'        => 'deposit_lock',
                    'amount'      => $freshLoan->deposit_amount,
                    'status'      => 'success',
                    'description' => 'Deposit pinjam buku: ' . $book->title,
                ]);

                $freshLoan->payDeposit();
                $book->decrement('available_stock');

                Notification::create([
                    'user_id' => $freshLoan->user_id,
                    'title'   => __('deposit_confirmed_title'),
                    'message' => __('deposit_confirmed_message', [
                        'amount' => number_format($freshLoan->deposit_amount, 0, ',', '.'),
                        'title'  => $book->title,
                    ]),
                    'type' => 'success',
                    'icon' => 'check-circle',
                ]);
            });

            // AJAX (tanpa reload): return JSON + SVG QR baru (sudah tidak di-lock)
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                $qr = $loan->generateQrToken();
                $qrContent = $qr['url']; // sudah lunas → token asli
                $svg = QrCode::size(200)->backgroundColor(255, 255, 255, 0)->color(0, 0, 0)->generate($qrContent);

                return response()->json([
                    'success'      => true,
                    'deposit_paid' => true,
                    'svg'          => $svg,
                    'expiry'       => $qr['expiry'],
                    'message'      => __('deposit_confirmed'),
                ]);
            }

            return back()->with('success', __('deposit_confirmed'));

        } catch (\Exception $e) {
            Log::error('Pay deposit failed: ' . $e->getMessage());

            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    private function cleanupUserBooking($userId, $bookId)
    {
        Booking::where('user_id', $userId)
            ->where('book_id', $bookId)
            ->where('status', 'waiting')
            ->update(['status' => 'completed']);
    }

    public function printTicket(BookLoan $loan)
    {
        if ($loan->user_id !== Auth::id()) {
            abort(403);
        }

        $loan->load('book.author', 'book.publisher');

        $queueCount = Booking::where('book_id', $loan->book_id)
            ->where('status', 'waiting')
            ->count();

        $hasQueue    = $queueCount > 0;
        $canExtend   = $loan->canExtend();
        $canExtend   = !$loan->is_extended && !$hasQueue && $loan->status !== 'overdue';
        $currentPage  = $loan->current_page ?? 0;
        $totalPages   = $loan->book->total_pages ?? 0;
        $progressPercent = $totalPages > 0 ? round(($currentPage / $totalPages) * 100) : 0;

        $pdf = Pdf::loadView('user.loan-detail-pdf', compact(
            'loan', 'hasQueue', 'queueCount', 'canExtend',
            'currentPage', 'totalPages', 'progressPercent'
        ));

        return $pdf->stream('loan-' . $loan->loan_code . '.pdf');
    }
}
