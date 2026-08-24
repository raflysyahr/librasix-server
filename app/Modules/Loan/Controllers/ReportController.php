<?php

namespace App\Modules\Loan\Controllers;

use App\Modules\Loan\Models\BookLoan;
use App\Modules\Catalog\Models\Book;
use App\Modules\User\Models\User;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facades\Pdf;

class ReportController extends \App\Http\Controllers\Controller
{
    public function loans(Request $request)
    {
        $query = BookLoan::with(['user', 'book']);

        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->date_from) {
            $query->whereDate('loan_date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('loan_date', '<=', $request->date_to);
        }

        $loans = $query->orderBy('loan_date', 'desc')->get();

        $pdf = Pdf::loadView('admin.reports.loans', [
            'loans'   => $loans,
            'filters' => $request->only(['status', 'date_from', 'date_to']),
        ]);

        return $pdf->download('laporan-peminjaman-' . date('Y-m-d') . '.pdf');
    }

    public function books(Request $request)
    {
        $query = Book::with(['author', 'publisher', 'category']);

        if ($request->category) {
            $query->where('category_id', $request->category);
        }

        if ($request->risk) {
            $query->where('risk_level', $request->risk);
        }

        $books = $query->orderBy('title')->get();

        $pdf = Pdf::loadView('admin.reports.books', [
            'books'   => $books,
            'filters' => $request->only(['category', 'risk']),
        ]);

        return $pdf->download('laporan-buku-' . date('Y-m-d') . '.pdf');
    }

    public function fines(Request $request)
    {
        $query = BookLoan::with(['user', 'book'])
            ->where('fine_amount', '>', 0);

        if ($request->paid === 'paid') {
            $query->where('fine_paid', true);
        } elseif ($request->paid === 'unpaid') {
            $query->where('fine_paid', false);
        }

        if ($request->date_from) {
            $query->whereDate('loan_date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('loan_date', '<=', $request->date_to);
        }

        $fines = $query->orderBy('loan_date', 'desc')->get();
        $totalFines = $fines->sum('fine_amount');
        $paidFines = $fines->where('fine_paid', true)->sum('fine_amount');
        $unpaidFines = $fines->where('fine_paid', false)->sum('fine_amount');

        $pdf = Pdf::loadView('admin.reports.fines', [
            'fines'      => $fines,
            'totalFines' => $totalFines,
            'paidFines'  => $paidFines,
            'unpaidFines'=> $unpaidFines,
            'filters'    => $request->only(['paid', 'date_from', 'date_to']),
        ]);

        return $pdf->download('laporan-denda-' . date('Y-m-d') . '.pdf');
    }

    public function users(Request $request)
    {
        $query = User::query();

        if ($request->role) {
            $query->where('role', $request->role);
        }

        if ($request->verified === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif ($request->verified === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        $users = $query->orderBy('created_at', 'desc')->get();
        $totalUsers = $query->count();
        $verifiedUsers = $query->whereNotNull('email_verified_at')->count();
        $adminUsers = $query->where('role', 'admin')->count();

        $pdf = Pdf::loadView('admin.reports.users', [
            'users'         => $users,
            'totalUsers'    => $totalUsers,
            'verifiedUsers' => $verifiedUsers,
            'adminUsers'    => $adminUsers,
            'filters'       => $request->only(['role', 'verified']),
        ]);

        return $pdf->download('laporan-user-' . date('Y-m-d') . '.pdf');
    }
}
