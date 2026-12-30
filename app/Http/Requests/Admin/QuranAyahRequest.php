<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class QuranAyahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'text_in_ar' => ['required', 'string', 'max:2000'],
            'text_in_bn' => ['required', 'string', 'max:2000'],
            'text_in_en' => ['nullable', 'string', 'max:2000'],
            'audio_in_ar' => ['nullable', 'url:http,https', 'max:2000'],
        ];
    }
}
