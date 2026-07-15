<?php

namespace App\Http\Controllers;

use App\Jobs\SendTwilioSMS;
use App\Services\TwilioService;
use Illuminate\Http\Request;
use Nette\Utils\Random;

class TwilioController extends Controller
{
    public function __construct(TwilioService $twilio) {}
    public function send(Request $request)
    {
        try {
            $otp = random_int(100000, 999999);
            SendTwilioSMS::dispatch($request->phone, 'Hello from Unimate!.' . 'OTP: ' . $otp);
            return response()->json([
                'success' => true,
                'message' => 'OTP has been sent to your phone number',
                'result' => null,
                'errors' => null,
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
}
