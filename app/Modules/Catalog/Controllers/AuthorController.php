<?php
namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AuthorController extends Controller
{
    public function index()
    {
        $authors = Author::withCount('books')->paginate(20);
        return view('admin.authors.index', compact('authors'));
    }

    public function create()
    {
        return view('admin.authors.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'photo_url' => 'nullable|url',
        ]);

        $data = $request->only(['name', 'bio']);

        if ($request->filled('photo_url')) {
            $data['photo'] = $request->photo_url;
        } elseif ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('authors', 'public');
        }

        Author::create($data);
        return redirect()->route('admin.authors.index')->with('success', __('author_added'));
    }

    public function edit(Author $author)
    {
        return view('admin.authors.edit', compact('author'));
    }

    public function update(Request $request, Author $author)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'photo_url' => 'nullable|url',
        ]);

        $data = $request->only(['name', 'bio']);

        if ($request->filled('photo_url')) {
            if ($author->photo && !str_starts_with($author->photo, 'http')) {
                Storage::disk('public')->delete($author->photo);
            }
            $data['photo'] = $request->photo_url;
        } elseif ($request->hasFile('photo')) {
            if ($author->photo && !str_starts_with($author->photo, 'http')) {
                Storage::disk('public')->delete($author->photo);
            }
            $data['photo'] = $request->file('photo')->store('authors', 'public');
        }

        $author->update($data);
        return redirect()->route('admin.authors.index')->with('success', __('author_updated'));
    }

    public function publicIndex(Request $request)
    {
        $authors = Author::withCount('books')->paginate(4);
        return view('authors.index', compact('authors'));
    }

    public function publicFetch(Request $request)
    {
        $authors = Author::withCount('books')->orderBy('name')
            ->paginate(min(24, max(1, $request->integer('per_page', 4))));

        return response()->json([
            'data' => $authors->through(fn($author) => [
                'id' => $author->id,
                'name' => $author->name,
                'bio' => $author->bio,
                'photo' => $author->photo,
                'photo_url' => $author->photo_url,
                'books_count' => $author->books_count,
            ])->values(),
            'pagination' => [
                'current_page' => $authors->currentPage(),
                'last_page' => $authors->lastPage(),
                'per_page' => $authors->perPage(),
                'total' => $authors->total(),
                'from' => $authors->firstItem(),
                'to' => $authors->lastItem(),
            ],
        ]);
    }

    public function destroy(Author $author)
    {
        if ($author->books()->exists()) {
            return back()->with('error', __('author_still_has_books'));
        }
        if ($author->photo) {
            Storage::disk('public')->delete($author->photo);
        }
        $author->delete();
        return redirect()->route('admin.authors.index')->with('success', __('author_deleted'));
    }
}
