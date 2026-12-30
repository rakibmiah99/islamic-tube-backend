<?php

namespace App\Utils;

use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class Sms
{
    /**
     * Send a text message.
     *
     * No SMS gateway is connected yet: on local and testing the message is written to
     * the log, and anywhere else this fails so that no one waits for a code that
     * was never sent. Call the gateway from here.
     */
    public function send(string $phone, string $message): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new ServiceUnavailableHttpException(message: 'SMS sending is not set up yet.');
        }

        Log::info("SMS to {$phone}: {$message}");
    }
}
