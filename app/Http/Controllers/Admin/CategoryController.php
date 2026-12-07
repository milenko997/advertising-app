<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CategoryController extends Controller
{
    use \App\Http\Controllers\Concerns\HasPagination;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = $request->input('search', '');

        $paginator = Category::with('parent')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->paginate(21);

        $categories = $paginator->getCollection()->map(fn ($c) => [
            'id'          => $c->id,
            'name'        => $c->name,
            'slug'        => $c->slug,
            'parent_id'   => $c->parent_id,
            'parent_name' => $c->parent?->name,
        ])->values();

        if ($request->ajax() && !$request->hasHeader('X-Inertia')) {
            return response()->json([
                'categories' => $categories,
                'hasMore'    => $paginator->hasMorePages(),
                'search'     => $search,
            ]);
        }

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $this->paginationData($paginator, $categories->values()->all()),
            'search'     => $search,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Http\Response
     */
    public function create()
    {
        $categories = Category::whereNull('parent_id')->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Admin/Categories/Create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name'      => 'required|unique:categories|max:255',
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->whereNull('parent_id')],
        ]);

        Category::create($validatedData);

        Cache::forget('nav_categories');

        return redirect()->route('admin.kategorije.index')->with('success', 'Kategorija je uspešno kreirana.');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Category  $category
     * @return \Illuminate\Http\Response
     */
    public function show(Category $category)
    {
        // no needed for now
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Category  $category
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Http\Response
     */
    public function edit(Category $category)
    {
        $categories = Category::whereNull('parent_id')->where('id', '!=', $category->id)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Admin/Categories/Edit', [
            'category'   => [
                'id'        => $category->id,
                'slug'      => $category->slug,
                'name'      => $category->name,
                'parent_id' => $category->parent_id,
            ],
            'categories' => $categories,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Category  $category
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Category $category)
    {
        $validatedData = $request->validate([
            'name'      => 'required|unique:categories,name,' . $category->id . '|max:255',
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->whereNull('parent_id')->where('id', '!=', $category->id)],
        ]);

        $category->update($validatedData);

        Cache::forget('nav_categories');

        return redirect()->route('admin.kategorije.index')->with('success', 'Kategorija je uspešno ažurirana.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Category  $category
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Category $category)
    {
        // Ads must never disappear as a side effect of removing a category.
        $childCount = $category->children()->count();
        $adCount    = $category->advertisements()->count();

        if ($childCount > 0 || $adCount > 0) {
            $reasons = array_filter([
                $childCount ? "{$childCount} podkategorija" : null,
                $adCount ? "{$adCount} oglasa" : null,
            ]);

            return back()->with('error', 'Kategorija se ne može obrisati jer sadrži ' . implode(' i ', $reasons)
                . '. Premestite ih u drugu kategoriju pa pokušajte ponovo.');
        }

        // Only already-deleted ads remain: remove them through Eloquent so their
        // images and favorites are cleaned up as well.
        $category->advertisements()->onlyTrashed()->get()->each->forceDelete();

        $category->delete();

        Cache::forget('nav_categories');

        return redirect()->route('admin.kategorije.index')->with('success', 'Kategorija je uspešno obrisana.');
    }
}
