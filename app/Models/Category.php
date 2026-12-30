<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

#[Fillable(['parent_id', 'name', 'slug', 'position'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
        ];
    }

    /**
     * Every category, each followed by its sub categories, with a "depth" of 0 for the top level.
     *
     * @return Collection<int, Category>
     */
    public static function tree(): Collection
    {
        $children = static::orderBy('position')->orderBy('id')->get()->groupBy(fn (Category $category): int => (int) $category->parent_id);
        $tree = new Collection;

        $append = function (int $parentId, int $depth) use (&$append, $children, $tree): void {
            foreach ($children->get($parentId, []) as $category) {
                $tree->push($category->setAttribute('depth', $depth));
                $append($category->id, $depth + 1);
            }
        };

        $append(0, 0);

        return $tree;
    }

    /**
     * @param  Collection<int, Category>|null  $tree  pass an already loaded tree to avoid querying again
     * @return list<int>
     */
    public function selfAndDescendantIds(?Collection $tree = null): array
    {
        $ids = [$this->id];

        // In tree order a parent always comes before its sub categories.
        foreach ($tree ?? static::tree() as $category) {
            if (in_array((int) $category->parent_id, $ids, true)) {
                $ids[] = $category->id;
            }
        }

        return $ids;
    }

    /**
     * @return list<string|object>
     */
    public static function parentRules(?Category $category): array
    {
        return [
            'nullable',
            'integer',
            'exists:categories,id',
            Rule::notIn($category?->selfAndDescendantIds() ?? []),
        ];
    }

    public static function nextPosition(?int $parentId): int
    {
        return (int) static::where('parent_id', $parentId)->max('position') + 1;
    }

    /**
     * Unlike Str::slug(), this keeps Bangla letters together with their vowel signs.
     */
    public static function slugify(string $text): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', Str::lower($text)), '-');
    }
}
