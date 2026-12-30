<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class RegisterRequest extends PhoneRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [...parent::rules()['phone'], 'unique:users,phone'],
            'password' => ['required', 'string', Password::min(8), 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'phone.unique' => 'This phone number is already registered.',
        ];
    }
}
