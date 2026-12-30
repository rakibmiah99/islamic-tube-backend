<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Video;
use App\Utils\Helper;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class CategoryController extends Controller
{
    /**
     * The category tree. A category's total includes its sub categories.
     */
    public function index(): JsonResponse
    {
        $tree = Category::tree();
        $counts = Video::visible()->whereNotNull('category_id')
            ->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');
        $children = $tree->groupBy(fn (Category $category): int => (int) $category->parent_id);

        $build = function (int $parentId) use (&$build, $children, $counts, $tree): Collection {
            return collect($children->get($parentId, []))->map(fn (Category $category): array => [
                'name' => $category->name,
                'slug' => $category->slug,
                'total_videos' => (int) $counts->only($category->selfAndDescendantIds($tree))->sum(),
                'children' => $build($category->id),
            ])->values();
        };

        return Helper::ApiResponse('', $build(0));
    }
}
