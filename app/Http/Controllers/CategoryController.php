<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Video;
use App\Utils\Helper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CategoryController extends Controller
{
    /**
     * The category tree. A category's total includes its sub categories.
     * With "mine", only what the user chose to see, and the parents above it.
     */
    public function index(Request $request): JsonResponse
    {
        $tree = Category::tree();
        $interests = $request->boolean('mine') ? Helper::GetUser()?->interestCategoryIds() : null;
        $counts = Video::visible()->whereNotNull('category_id')
            ->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');
        $children = $tree->groupBy(fn (Category $category): int => (int) $category->parent_id);

        $isShown = fn (Category $category): bool => $interests === null
            || array_intersect($category->selfAndDescendantIds($tree), $interests) !== [];

        $build = function (int $parentId) use (&$build, $children, $counts, $tree, $isShown): Collection {
            return collect($children->get($parentId, []))->filter($isShown)->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'total_videos' => (int) $counts->only($category->selfAndDescendantIds($tree))->sum(),
                'children' => $build($category->id),
            ])->values();
        };

        return Helper::ApiResponse('', $build(0));
    }
}
