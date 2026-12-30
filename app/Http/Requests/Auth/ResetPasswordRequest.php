<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends PhoneRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', Password::min(8), 'max:255'],
        ];
    }
}
