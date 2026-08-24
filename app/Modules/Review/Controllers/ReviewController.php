<?php

namespace App\Modules\Review\Controllers;

use App\Modules\Review\Models\Review;
use App\Modules\Catalog\Models\Book;
use App\Modules\Loan\Models\BookLoan;
use App\Services\BadWordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReviewController extends \App\Http\Controllers\Controller
{
    public function store(Request $request, Book $book)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();

        try {
            DB::transaction(function () use ($request, $book, $user) {
                Book::lockForUpdate()->findOrFail($book->id);

                $hasReturned = BookLoan::where('user_id', $user->id)
                    ->where('book_id', $book->id)
                    ->where('status', 'returned')
                    ->exists();

                if (!$hasReturned) {
                    throw new \Exception(__('review_only_for_borrowers'));
                }

                $exists = Review::where('user_id', $user->id)
                    ->where('book_id', $book->id)
                    ->exists();

                if ($exists) {
                    throw new \Exception(__('already_reviewed_book'));
                }

                $isFlagged = (new BadWordService())->containsBadWord($request->review ?? '');

                Review::create([
                    'user_id'    => $user->id,
                    'book_id'    => $book->id,
                    'rating'     => $request->rating,
                    'review'     => $request->review,
                    'is_flagged' => $isFlagged,
                ]);
            });

            return back()->with('success', __('review_saved'));

        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, Review $review)
    {
        if ($review->user_id !== Auth::id()) {
            return back()->with('error', __('unauthorized'));
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:500',
        ]);

        $isFlagged = (new BadWordService())->containsBadWord($request->review ?? '');

        $review->update([
            'rating'     => $request->rating,
            'review'     => $request->review,
            'is_flagged' => $isFlagged,
        ]);

        return back()->with('success', __('review_updated'));
    }

    public function destroy(Review $review)
    {
        if (!Auth::user()->isAdmin()) {
            return back()->with('error', __('unauthorized'));
        }

        $review->delete();

        return back()->with('success', __('review_deleted'));
    }
}
