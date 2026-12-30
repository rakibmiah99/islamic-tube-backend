<?php

namespace App\Http\Requests\Auth;

use App\Utils\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request identified by a phone number, which is normalized before validation.
 */
class PhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\+8801[3-9][0-9]{8}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number, e.g. 01712345678.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($phone = PhoneNumber::normalize($this->input('phone'))) {
            $this->merge(['phone' => $phone]);
        }
    }
}
