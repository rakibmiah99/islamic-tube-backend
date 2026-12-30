<?php

namespace App\Http\Requests;

use App\Http\Requests\Auth\PhoneRequest;

class UserLoginRequest extends PhoneRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'password' => ['required', 'string'],
        ];
    }
}
