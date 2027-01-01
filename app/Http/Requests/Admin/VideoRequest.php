<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VideoRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('videos')->ignore($this->route('video'))],
            'description' => ['nullable', 'string', 'max:255'],
            'long_description' => ['nullable', 'string', 'max:20000'],
            'thumbnail' => ['required', 'url:http,https', 'max:2000'],
            'published_at' => ['nullable', 'date'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'youtube_channel_id' => ['nullable', 'integer', 'exists:youtube_channels,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Category::slugify($this->string('slug'))]);
    }
}
