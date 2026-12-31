<?php

namespace App\Utils;

use Illuminate\Http\Request;

/**
 * Who is watching: a logged in user, the app on one device, or both.
 */
class Viewer
{
    /**
     * The names this viewer's watching is kept under, the one to write to first.
     * Empty when there is nothing to tell them by.
     *
     * @return list<string>
     */
    public static function keys(Request $request): array
    {
        $userId = Helper::GetUserID();
        $deviceId = (string) $request->header('X-Device-Id');

        return array_values(array_filter([
            $userId ? "user:{$userId}" : null,
            preg_match('/^[A-Za-z0-9-]{16,64}$/', $deviceId) ? "device:{$deviceId}" : null,
        ]));
    }
}
