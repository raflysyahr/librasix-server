<?php
namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Publisher;
use Illuminate\Http\Request;

class PublisherController extends Controller
{
    public function index()
    {
        $publishers = Publisher::withCount('books')->paginate(20);
        return view('admin.publishers.index', compact('publishers'));
    }

    public function create()
    {
        return view('admin.publishers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'city' => 'nullable|string|max:100',
            'website' => 'nullable|url|max:255',
        ]);
        Publisher::create($request->only(['name', 'city', 'website']));
        return redirect()->route('admin.publishers.index')->with('success', __('publisher_added'));
    }

    public function edit(Publisher $publisher)
    {
        return view('admin.publishers.edit', compact('publisher'));
    }

    public function update(Request $request, Publisher $publisher)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'city' => 'nullable|string|max:100',
            'website' => 'nullable|url|max:255',
        ]);
        $publisher->update($request->only(['name', 'city', 'website']));
        return redirect()->route('admin.publishers.index')->with('success', __('publisher_updated'));
    }

    public function publicIndex()
    {
        $publishers = Publisher::withCount('books')->paginate(20);
        return view('publishers.index', compact('publishers'));
    }

    public function destroy(Publisher $publisher)
    {
        if ($publisher->books()->exists()) {
            return back()->with('error', __('publisher_still_has_books'));
        }
        $publisher->delete();
        return redirect()->route('admin.publishers.index')->with('success', __('publisher_deleted'));
    }
}
