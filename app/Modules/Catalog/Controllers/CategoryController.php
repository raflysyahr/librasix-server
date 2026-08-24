<?php
namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('books')->paginate(20);
        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:100', 'color' => 'required|string']);
        Category::create([
            'name'  => $request->name,
            'slug'  => Str::slug($request->name),
            'color' => $request->color,
            'description' => $request->description,
        ]);
        return redirect()->route('admin.categories.index')->with('success', __('category_added'));
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $request->validate(['name' => 'required|string|max:100']);
        $category->update($request->only(['name', 'color', 'description']));
        return redirect()->route('admin.categories.index')->with('success', __('category_updated'));
    }

    public function publicIndex()
    {
        $categories = Category::withCount('books')->orderBy('name')->paginate(6);
        return view('categories.index', compact('categories'));
    }

    public function publicFetch(Request $request)
    {
        $categories = Category::withCount('books')->orderBy('name')
            ->paginate(min(24, max(1, $request->integer('per_page', 6))));

        return response()->json([
            'data' => $categories->through(fn($cat) => [
                'id'          => $cat->id,
                'name'        => $cat->name,
                'slug'        => $cat->slug,
                'color'       => $cat->color,
                'description' => $cat->description,
                'books_count' => $cat->books_count,
            ])->values(),
            'pagination' => [
                'current_page' => $categories->currentPage(),
                'last_page'    => $categories->lastPage(),
                'per_page'     => $categories->perPage(),
                'total'        => $categories->total(),
                'from'         => $categories->firstItem(),
                'to'           => $categories->lastItem(),
            ],
        ]);
    }

    public function publicShow(Category $category)
    {
        $books = $category->books()->with(['author', 'category'])->paginate(4);
        return view('categories.show', compact('category', 'books'));
    }

    public function destroy(Category $category)
    {
        if ($category->books()->exists()) {
            return back()->with('error', __('category_still_has_books'));
        }
        $category->delete();
        return redirect()->route('admin.categories.index')->with('success', __('category_deleted'));
    }
}
