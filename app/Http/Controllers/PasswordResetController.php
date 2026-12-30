<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\PhoneRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Utils\Helper;
use App\Utils\Sms;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class PasswordResetController extends Controller
{
    private const CODE_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const MAX_CODES_PER_HOUR = 3;

    public function sendCode(PhoneRequest $request, Sms $sms): JsonResponse
    {
        $phone = $request->validated('phone');

        if (! User::where('phone', $phone)->exists()) {
            return Helper::ApiResponse('No account found with this phone number.', null, 404, false);
        }

        $limiter = "password-reset-send:{$phone}";

        if (RateLimiter::tooManyAttempts($limiter, self::MAX_CODES_PER_HOUR)) {
            return Helper::ApiResponse('Too many codes requested. Please try again later.', null, 429, false);
        }

        $code = (string) random_int(100000, 999999);

        $sms->send($phone, "Your MubahTube password reset code is {$code}. It expires in ".self::CODE_MINUTES.' minutes.');

        RateLimiter::hit($limiter, 3600);
        RateLimiter::clear($this->attemptsKey($phone));
        Cache::put($this->codeKey($phone), Hash::make($code), now()->addMinutes(self::CODE_MINUTES));

        return Helper::ApiResponse('A verification code has been sent.');
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $phone = $data['phone'];

        // Counted before the code is checked, so parallel guesses cannot get past the limit.
        if (RateLimiter::hit($this->attemptsKey($phone), self::CODE_MINUTES * 60) > self::MAX_ATTEMPTS) {
            Cache::forget($this->codeKey($phone));

            return Helper::ApiResponse('Too many wrong attempts. Please request a new code.', null, 429, false);
        }

        $hash = Cache::get($this->codeKey($phone));
        $user = User::where('phone', $phone)->first();

        if (! $hash || ! $user || ! Hash::check($data['code'], $hash)) {
            return Helper::ApiResponse('Incorrect verification code.', null, 422, false);
        }

        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        Cache::forget($this->codeKey($phone));
        RateLimiter::clear($this->attemptsKey($phone));

        return Helper::ApiResponse('Password reset. Please log in.');
    }

    private function codeKey(string $phone): string
    {
        return "password-reset-code:{$phone}";
    }

    private function attemptsKey(string $phone): string
    {
        return "password-reset-attempts:{$phone}";
    }
}
