<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<ValidationRule|string|object>>
     */
    public function rules(): array
    {
        return [
            'parent_id' => Category::parentRules($this->route('category')),
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($this->route('category'))],
            'position' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent_id.not_in' => 'A category cannot be placed under itself or its own sub category.',
        ];
    }

    /**
     * A blank slug is built from the name, and a blank position goes to the end of the list.
     */
    protected function prepareForValidation(): void
    {
        $category = $this->route('category');

        $this->merge([
            'slug' => $this->filled('slug')
                ? Category::slugify($this->string('slug'))
                : $this->freeSlug(Category::slugify($this->string('name')), $category),
            'position' => $this->filled('position')
                ? $this->input('position')
                : $category->position ?? Category::nextPosition($this->integer('parent_id') ?: null),
        ]);
    }

    private function freeSlug(string $base, ?Category $category): string
    {
        $slug = $base;

        for ($number = 2; $slug !== '' && Category::where('slug', $slug)->whereKeyNot($category?->id)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
