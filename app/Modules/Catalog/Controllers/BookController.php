<?php
namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\Catalog\Models\Category;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\Loan\Models\LoanRequest;
use App\Modules\Loan\Models\Booking;
use App\Modules\Loan\Models\Wishlist;
use App\Modules\Review\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class BookController extends Controller
{
    public function __construct()
    {
        $this->middleware('throttle:15,1')->only('store');
        $this->middleware('throttle:30,1')->only('update');
        $this->middleware('throttle:10,1')->only('destroy');
    }

    public function index(Request $request)
    {
        if (request()->routeIs('admin.books.*')) {
            return view('admin.books.index', [
                'categories' => Category::all(),
                'authors' => Author::all(),
                'publishers' => Publisher::all(),
            ]);
        }

        $query = Book::with(['author', 'publisher', 'category'])->where('is_active', true);

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                  ->orWhereHas('author', fn($a) => $a->where('name', 'like', "%{$request->search}%"))
                  ->orWhereHas('publisher', fn($p) => $p->where('name', 'like', "%{$request->search}%"))
                  ->orWhere('isbn', 'like', "%{$request->search}%");
            });
        }
        if ($request->category) $query->where('category_id', $request->category);
        if ($request->author) $query->where('author_id', $request->author);
        if ($request->publisher) $query->where('publisher_id', $request->publisher);
        if ($request->available) $query->where('available_stock', '>', 0);
        if ($request->risk) $query->where('risk_level', $request->risk);

        $books = $query->paginate(4)->withQueryString();
        $categories = Category::all();
        $authors = Author::all();
        $publishers = Publisher::all();

        return view('books.index', compact('books', 'categories', 'authors', 'publishers'));
    }

    public function publicFetch(Request $request)
    {
        $query = Book::with(['author', 'publisher', 'category'])->where('is_active', true);

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                  ->orWhereHas('author', fn($a) => $a->where('name', 'like', "%{$request->search}%"))
                  ->orWhereHas('publisher', fn($p) => $p->where('name', 'like', "%{$request->search}%"))
                  ->orWhere('isbn', 'like', "%{$request->search}%");
            });
        }
        if ($request->category) $query->where('category_id', $request->category);
        if ($request->author) $query->where('author_id', $request->author);
        if ($request->publisher) $query->where('publisher_id', $request->publisher);
        if ($request->available) $query->where('available_stock', '>', 0);
        if ($request->risk) $query->where('risk_level', $request->risk);

        $perPage = $request->integer('per_page', 4);
        $books = $query->paginate(min($perPage, 48))->withQueryString();

        return response()->json([
            'data' => $books->through(fn($book) => [
                'id' => $book->id,
                'title' => $book->title,
                'slug' => $book->slug,
                'cover_url' => $book->cover_url,
                'available_stock' => $book->available_stock,
                'risk_level' => $book->risk_level,
                'risk_label' => $book->risk_label,
                'author' => $book->author ? ['id' => $book->author->id, 'name' => $book->author->name] : null,
                'category' => $book->category ? ['id' => $book->category->id, 'name' => $book->category->name, 'color' => $book->category->color] : null,
            ])->values(),
            'pagination' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
                'from' => $books->firstItem(),
                'to' => $books->lastItem(),
            ],
        ]);
    }

    public function adminSearch(Request $request)
    {
        $query = Book::with(['author', 'publisher', 'category']);

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                  ->orWhere('isbn', 'like', "%{$request->search}%")
                  ->orWhereHas('author', fn($a) => $a->where('name', 'like', "%{$request->search}%"));
            });
        }
        if ($request->category) $query->where('category_id', $request->category);
        if ($request->status === 'active') $query->where('is_active', true);
        if ($request->status === 'inactive') $query->where('is_active', false);
        if ($request->featured) $query->where('is_featured', true);

        $books = $query->orderBy('created_at', 'desc')->take(15)->get();

        return response()->json([
            'books' => $books->map(fn($book) => [
                'id' => $book->id,
                'title' => $book->title,
                'author_name' => $book->author?->name,
                'publisher_name' => $book->publisher?->name,
                'category_name' => $book->category?->name,
                'publish_year' => $book->publish_year,
                'available_stock' => $book->available_stock,
                'stock' => $book->stock,
                'risk_level' => $book->risk_level,
                'risk_label' => $book->risk_label,
                'is_featured' => $book->is_featured,
                'is_active' => $book->is_active,
                'cover_url' => $book->cover_url,
                'isbn' => $book->isbn,
                'edit_url' => route('admin.books.edit', $book),
                'destroy_url' => route('admin.books.destroy', $book),
            ]),
        ]);
    }

    public function show(Book $book)
    {
        $book->load(['author', 'publisher', 'category']);
        $relatedBooks = Book::where('author_id', $book->author_id)
            ->where('id', '!=', $book->id)->take(4)->get();

        $userReview = null;
        $hasReturned = false;
        $averageRating = 0;
        $reviews = collect();

        if (auth()->check() && !auth()->user()->isAdmin()) {
            $userReview = Review::where('user_id', auth()->id())
                ->where('book_id', $book->id)
                ->first();

            $hasReturned = BookLoan::where('user_id', auth()->id())
                ->where('book_id', $book->id)
                ->where('status', 'returned')
                ->exists();
        }

        $reviews = Review::with('user')
            ->where('book_id', $book->id)
            ->latest()
            ->take(10)
            ->get();

        if ($reviews->isNotEmpty()) {
            $averageRating = round($reviews->avg('rating'), 1);
        }

        $totalBorrowers = BookLoan::where('book_id', $book->id)->whereIn('status', ['active', 'overdue', 'returned'])->count();

        if ($totalBorrowers > 1000) {
            $displayBorrowers = round($totalBorrowers / 1000, 1) . 'k+';
        } elseif ($totalBorrowers > 99) {
            $displayBorrowers = '99+';
        } else {
            $displayBorrowers = $totalBorrowers . " " . __("books_times_borrowed");
        }
        $details = [
            ['label' => __('books_detail_publisher'), 'value' => $book->publisher->name, 'html' => false],
            ['label' => __('books_detail_year'), 'value' => $book->publish_year, 'html' => false],
            ['label' => __('books_detail_language'), 'value' => $book->language, 'html' => false],
            ['label' => __('books_detail_pages'), 'value' => $book->total_pages ? $book->total_pages . ' ' . __('books_stock_format') : '—', 'html' => false],
            ['label' => __('books_detail_stock'), 'value' => __('books_available_stock', ['available' => $book->available_stock, 'total' => $book->stock]), 'html' => false],
            ['label' => __('books_detail_fine_per_day'), 'value' => 'Rp ' . number_format($book->late_fee_per_day, 0, ',', '.'), 'html' => false],
            ['label' => __('books_detail_replacement'), 'value' => 'Rp ' . number_format($book->replacement_price, 0, ',', '.'), 'html' => false],
            ['label' => __('books_detail_borrowed'), 'value' => '<span class="cursor-pointer hover:text-primary-600 transition-colors" title="Click for details" onclick="showBorrowersModal(' . $totalBorrowers . ')">' . $displayBorrowers . '</span>', 'html' => true],
        ];

        if (auth()->check()) {
            $activeLoan = BookLoan::where('user_id', auth()->id())
                ->where('book_id', $book->id)
                ->whereIn('status', ['active', 'overdue'])
                ->first();
            $pendingRequest = LoanRequest::where('user_id', auth()->id())
                ->where('book_id', $book->id)
                ->where('status', 'pending')
                ->first();

            $userBooking = Booking::where('user_id', auth()->id())
                ->where('book_id', $book->id)
                ->whereIn('status', ['waiting', 'active'])
                ->first();
            $hasWaitingQueue = Booking::where('book_id', $book->id)
                ->where('status', 'waiting')
                ->exists();
            $inWishlist = Wishlist::where('user_id', auth()->id())
                ->where('book_id', $book->id)
                ->exists();

            return view('books.show', compact('book', 'relatedBooks', 'userReview', 'hasReturned', 'reviews', 'averageRating','totalBorrowers','activeLoan','pendingRequest','userBooking','hasWaitingQueue','inWishlist','displayBorrowers','details'));
        } else {
            return view('books.show', compact('book', 'relatedBooks', 'userReview', 'hasReturned', 'reviews', 'averageRating','totalBorrowers','displayBorrowers','details'));
        }
    }

    public function create()
    {
        $authors = Author::all();
        $publishers = Publisher::all();
        $categories = Category::all();
        return view('admin.books.create', compact('authors', 'publishers', 'categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|max:255',
            'author_id' => 'required|exists:authors,id',
            'publisher_id' => 'required|exists:publishers,id',
            'category_id' => 'required|exists:categories,id',
            'publish_year' => 'required|integer|min:1000|max:' . (date('Y') + 1),
            'stock' => 'required|integer|min:1',
            'cover' => 'nullable|image|max:2048',
            'ebook' => 'nullable|file|mimes:pdf|max:51200',
            'isbn' => 'nullable|max:20',
            'synopsis' => 'nullable|max:1000',
            'total_pages' => 'nullable|integer|min:1',
            'language' => 'nullable|max:50',
            'edition' => 'nullable|max:50',
            'weight' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'shelf_location' => 'nullable|max:20',
            'late_fee_per_day' => 'nullable|integer|min:0',
            'fine_multiplier' => 'nullable|integer|min:1|max:10',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'ebook_pages' => 'nullable|integer|min:1',
            'cover_url' => 'nullable|url|max:2048',
        ]);

        $data = $request->except('cover', 'ebook', 'cover_url');
        $data['slug'] = Str::slug($request->title) . '-' . time();
        $data['available_stock'] = $request->stock;
        $data['is_active'] = $request->boolean('is_active', true);
        $data['is_featured'] = $request->boolean('is_featured', false);

        if ($request->has('ebook_pages') && $request->ebook_pages) {
            $data['ebook_pages'] = (int) $request->ebook_pages;
        }

        if ($request->filled('fine_multiplier')) {
            $data['fine_multiplier'] = (int) $request->fine_multiplier;
        }

        if ($request->filled('cover_url')) {
            $data['cover'] = $request->cover_url;
        } elseif ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }

        if ($request->hasFile('ebook')) {
            $request->validate(['ebook' => 'file|mimes:pdf|max:51200']);
            $data['ebook_file'] = $request->file('ebook')->store('ebooks');
        }
        if ($request->filled('ebook_pages')) {
            $data['ebook_pages'] = $request->ebook_pages;
        } elseif (isset($data['ebook_file'])) {
            $pdfPath  = storage_path('app/' . $data['ebook_file']);
            $maxAutoDetect = 5 * 1024 * 1024;

            if (file_exists($pdfPath) && filesize($pdfPath) <= $maxAutoDetect) {
                $fileSize = filesize($pdfPath);
                $readSize = min(50 * 1024, $fileSize);
                $handle   = fopen($pdfPath, 'rb');
                fseek($handle, -$readSize, SEEK_END);
                $chunk = fread($handle, $readSize);
                fclose($handle);

                preg_match_all('/\/Type\s*\/Page[^s]/', $chunk, $matches);
                $data['ebook_pages'] = !empty($matches[0]) ? count($matches[0]) : null;
            } elseif (file_exists($pdfPath)) {
                $data['ebook_pages'] = $request->filled('ebook_pages')
                    ? (int) $request->ebook_pages
                    : null;
            }
        }

        Log::info('Book STORE - Request all: ', $request->all());
        Log::info('Book STORE - ebook_pages: ', [$request->input('ebook_pages') ?? 'null']);

        Book::create($data);
        return redirect()->route('admin.books.index')->with('success', __('book_added'));
    }

    public function edit(Book $book)
    {
        $authors = Author::all();
        $publishers = Publisher::all();
        $categories = Category::all();
        return view('admin.books.edit', compact('book', 'authors', 'publishers', 'categories'));
    }

    public function update(Request $request, Book $book)
    {
        Log::info('Book UPDATE - Method: ', [$request->method()]);
        Log::info('Book UPDATE - Action: ', [$request->getRequestUri()]);
        Log::info('Book UPDATE - All input: ', $request->except(['cover', 'ebook']));
        Log::info('Book UPDATE - Files: ', $request->allFiles());
        Log::info('Book UPDATE - hasFile ebook: ', [$request->hasFile('ebook')]);
        Log::info('Book UPDATE - _method: ', [$request->input('_method')]);

        $request->validate([
            'title' => 'required|max:255',
            'author_id' => 'required|exists:authors,id',
            'publisher_id' => 'required|exists:publishers,id',
            'category_id' => 'required|exists:categories,id',
            'publish_year' => 'required|integer|min:1000|max:' . (date('Y') + 1),
            'stock' => 'required|integer|min:1',
            'cover' => 'nullable|image|max:2048',
            'ebook' => 'nullable|file|mimes:pdf|max:51200',
            'isbn' => 'nullable|max:20',
            'synopsis' => 'nullable|max:1000',
            'total_pages' => 'nullable|integer|min:1',
            'language' => 'nullable|max:50',
            'edition' => 'nullable|max:50',
            'weight' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'shelf_location' => 'nullable|max:20',
            'late_fee_per_day' => 'nullable|numeric|min:0',
            'fine_multiplier' => 'nullable|integer|min:1|max:10',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'ebook_pages' => 'nullable|integer|min:1',
            'cover_url' => 'nullable|url|max:2048',
        ]);

        $data = $request->except(['cover', 'ebook', 'cover_url', '_token', '_method']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['is_featured'] = $request->boolean('is_featured', false);

        if ($request->has('ebook_pages') && $request->ebook_pages) {
            $data['ebook_pages'] = (int) $request->ebook_pages;
        }

        if ($request->filled('fine_multiplier')) {
            $data['fine_multiplier'] = (int) $request->fine_multiplier;
        }

        Log::info('Book UPDATE - Cover ');
        if ($request->filled('cover_url')) {
            if ($book->cover && !Str::startsWith($book->cover, ['http://', 'https://'])) {
                if (Storage::disk('public')->exists($book->cover)) {
                    Storage::disk('public')->delete($book->cover);
                }
            }
            Log::info('Book UPDATE - Cover URL');
            $data['cover'] = $request->cover_url;
        } elseif ($request->hasFile('cover')) {
            if ($book->cover && !Str::startsWith($book->cover, ['http://', 'https://'])) {
                if (Storage::disk('public')->exists($book->cover)) {
                    Storage::disk('public')->delete($book->cover);
                }
            }
            Log::info('Book UPDATE - Cover File');
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }

        if ($request->hasFile('ebook')) {
            if ($book->ebook_file) \Storage::delete($book->ebook_file);
            $data['ebook_file'] = $request->file('ebook')->store('ebooks');
        } else {
            Log::warning('Book UPDATE - No ebook file detected in request');
        }

        if ($request->filled('ebook_pages')) {
            $data['ebook_pages'] = $request->ebook_pages;
        } elseif (isset($data['ebook_file'])) {
            $pdfPath  = storage_path('app/' . $data['ebook_file']);
            $maxAutoDetect = 5 * 1024 * 1024;

            if (file_exists($pdfPath) && filesize($pdfPath) <= $maxAutoDetect) {
                $fileSize = filesize($pdfPath);
                $readSize = min(50 * 1024, $fileSize);
                $handle   = fopen($pdfPath, 'rb');
                fseek($handle, -$readSize, SEEK_END);
                $chunk = fread($handle, $readSize);
                fclose($handle);

                preg_match_all('/\/Type\s*\/Page[^s]/', $chunk, $matches);
                $data['ebook_pages'] = !empty($matches[0]) ? count($matches[0]) : null;
            } elseif (file_exists($pdfPath)) {
                $data['ebook_pages'] = $request->filled('ebook_pages')
                    ? (int) $request->ebook_pages
                    : null;
            }
        }

        Log::info('Book UPDATE - Request all: ', $request->all());
        Log::info('Book UPDATE - ebook_pages via input(): ', [$request->input('ebook_pages')]);
        Log::info('Book UPDATE - ebook_pages via has(): ', [$request->has('ebook_pages')]);

        $book->update($data);
        return redirect()->route('admin.books.index')->with('success', __('book_updated'));
    }

    public function destroy(Book $book)
    {
        if ($book->loans()->whereIn('status', ['active', 'overdue'])->exists()) {
            return back()->with('error', __('book_currently_borrowed'));
        }
        if ($book->cover && !Str::startsWith($book->cover, ['http://', 'https://'])) {
            if (Storage::disk('public')->exists($book->cover)) {
                Storage::disk('public')->delete($book->cover);
            }
        }
        if ($book->ebook_file && !Str::startsWith($book->ebook_file, ['http://', 'https://'])) {
            if (Storage::exists($book->ebook_file)) {
                Storage::delete($book->ebook_file);
            }
        }

        $book->delete();
        return redirect()->route('admin.books.index')->with('success', __('book_deleted'));
    }

    public function viewEbook(Book $book)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (!$book->hasEbook()) {
            return back()->with('error', __('this_book_does_not_have_an_ebook'));
        }

        $fullPath = storage_path('app/' . $book->ebook_file);

        if (!file_exists($fullPath)) {
            return back()->with('error', __('ebook_file_not_found'));
        }

        $streamUrl = URL::temporarySignedRoute(
            'books.ebook.stream',
            now()->addHours(2),
            ['book' => $book->slug]
        );

        return view('books.ebook', compact('book', 'streamUrl'));
    }

    public function streamEbook(Request $request, Book $book)
    {
        if (!$request->hasValidSignature()) {
            abort(403, __('link_invalid_or_expired'));
        }
        if (!auth()->check()) {
            return redirect()->route('login')->with('error', __('please_login_first'));
        }

        if (!$book->hasEbook()) {
            return back()->with('error', __('this_book_does_not_have_an_ebook'));
        }

        $ebookPath = $book->ebook_file;

        if (!Storage::exists($ebookPath)) {
            return back()->with('error', __('ebook_file_not_found'));
        }

        $fileSize = Storage::size($ebookPath);
        $fullPath = storage_path('app/' . $ebookPath);

        $start  = 0;
        $end    = $fileSize - 1;
        $status = 200;

        $headers = [
            'Content-Type'            => 'application/pdf',
            'Content-Disposition'     => 'inline; filename="ebook.pdf"',
            'Content-Length'          => $fileSize,
            'Accept-Ranges'           => 'bytes',
            'Cache-Control'           => 'no-store, no-cache, must-revalidate, private',
            'Pragma'                  => 'no-cache',
            'X-Content-Type-Options'  => 'nosniff',
            'X-Frame-Options'         => 'SAMEORIGIN',
            'Content-Security-Policy' => "default-src 'self'",
        ];

        if ($request->hasHeader('Range')) {
            $range = $request->header('Range');
            preg_match('/bytes=(\d+)-(\d*)/', $range, $matches);

            $start = (int) $matches[1];
            $end   = isset($matches[2]) && $matches[2] !== ''
                        ? (int) $matches[2]
                        : $fileSize - 1;

            $end    = min($end, $fileSize - 1);
            $length = $end - $start + 1;

            $status = 206;
            $headers['Content-Length'] = $length;
            $headers['Content-Range']  = "bytes {$start}-{$end}/{$fileSize}";
        }

        return response()->stream(
            function () use ($fullPath, $start, $end) {
                $handle    = fopen($fullPath, 'rb');
                fseek($handle, $start);

                $chunkSize = 1024 * 64;
                $remaining = $end - $start + 1;

                while (!feof($handle) && $remaining > 0) {
                    $readSize   = min($chunkSize, $remaining);
                    echo fread($handle, $readSize);
                    $remaining -= $readSize;
                    flush();
                }

                fclose($handle);
            },
            $status,
            $headers
        );
    }
}
