<?php

namespace App\Modules\Loan\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Loan\Models\BookLoan;
use Illuminate\Http\Request;

class AdminLoanController extends Controller
{
    /**
     * GET /api/admin/loans
     * Filter: status, user_id, search (loan_code/user.name), date_from, date_to
     */
    public function index(Request $request)
    {
        $query = BookLoan::with(['user:id,name,email,username', 'book:id,title,isbn,author_id,late_fee_per_day,risk_level']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('loan_code', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('date_from')) {
            $query->where('loan_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('loan_date', '<=', $request->date_to);
        }

        $loans = $query->latest()->paginate($request->integer('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $loans->items(),
            'meta' => [
                'current_page' => $loans->currentPage(),
                'per_page' => $loans->perPage(),
                'total' => $loans->total(),
                'last_page' => $loans->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/admin/loans/{loan}
     */
    public function show(BookLoan $loan)
    {
        $loan->load([
            'user:id,name,email,username,phone',
            'book:id,title,isbn,author_id,late_fee_per_day,risk_level',
            'book.author:id,name',
        ]);

        $fine = $loan->status === 'returned' && !$loan->fine_paid
            ? $loan->fine_amount
            : null;

        $overdueFine = in_array($loan->status, ['active', 'overdue']) && $loan->due_date < now()
            ? $loan->calculateFine()
            : null;

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $loan->id,
                'loan_code' => $loan->loan_code,
                'status' => $loan->status,
                'loan_date' => $loan->loan_date?->toDateString(),
                'due_date' => $loan->due_date?->toDateString(),
                'return_date' => $loan->return_date?->toDateString(),
                'pickup_at' => $loan->pickup_at?->toDateTimeString(),
                'is_extended' => $loan->is_extended,
                'days_remaining' => $loan->days_remaining,
                'days_overdue' => $loan->days_overdue,
                'fine_amount' => $loan->fine_amount,
                'fine_paid' => $loan->fine_paid,
                'unpaid_fine' => $fine,
                'overdue_fine' => $overdueFine,
                'deposit_amount' => $loan->deposit_amount,
                'deposit_status' => $loan->deposit_status,
                'current_page' => $loan->current_page,
                'total_pages' => $loan->total_pages,
                'user' => $loan->user,
                'book' => $loan->book,
            ],
        ]);
    }
}
