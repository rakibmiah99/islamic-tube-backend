<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryParentRequest;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Models\Video;
use App\Models\YoutubePlayList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::tree(),
            'videoTotals' => Video::whereNotNull('category_id')
                ->selectRaw('category_id, count(*) as total')
                ->groupBy('category_id')
                ->pluck('total', 'category_id'),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category, 'parents' => Category::tree()]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', "{$category->name} created.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'parents' => Category::tree()->except($category->selfAndDescendantIds()),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', "{$category->name} updated.");
    }

    public function updateParent(CategoryParentRequest $request, Category $category): RedirectResponse
    {
        $parentId = $request->integer('parent_id') ?: null;

        if ($parentId !== $category->parent_id) {
            $category->update(['parent_id' => $parentId, 'position' => Category::nextPosition($parentId)]);
        }

        return back()->with('success', "{$category->name} moved.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Sub categories and videos move up one level instead of being lost.
        DB::transaction(function () use ($category) {
            Category::where('parent_id', $category->id)->update(['parent_id' => $category->parent_id]);
            Video::where('category_id', $category->id)->update(['category_id' => $category->parent_id]);
            YoutubePlayList::where('category_id', $category->id)->update(['category_id' => $category->parent_id]);
            $category->delete();
        });

        return back()->with('success', "{$category->name} deleted.");
    }
}
