<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class QuranSurahRequest extends FormRequest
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
            'name_in_bn' => ['required', 'string', 'max:255'],
            'name_in_en' => ['required', 'string', 'max:255'],
            'name_in_ar' => ['required', 'string', 'max:255'],
            'translate_in_bn' => ['required', 'string', 'max:255'],
            'translate_in_en' => ['nullable', 'string', 'max:255'],
            'revelation_type' => ['required', 'in:Meccan,Medinan'],
        ];
    }
}
