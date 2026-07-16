<?php

namespace App\Services;

use App\Jobs\SendTwilioSMS;
use App\Models\OTP;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class SMSService
{

    protected Client $client;
    protected string $from;

    public function __construct()
    {
        $this->client = new Client(config('services.twilio.sid'), config('services.twilio.auth_token'));
        $this->from = config('services.twilio.from');
    }

    public function sendSMS(string $mobile, string $message)
    {
        $this->client->messages->create($mobile, [
            'from' => $this->from,
            'body' => $message,
        ]);
    }

    public function sendOTP(string $mobile, int $max = 2)
    {
        $stdMobile = preg_replace('/^0/', '+94', $mobile);
        OTP::where('mobile', $stdMobile)->where('is_used', false)->delete();
        $otp = random_int(100000, 999999);

        OTP::create(attributes: [
            'mobile' => $stdMobile,
            'code' => $otp,
            'expires_at' => Carbon::now()->addMinutes($max) // expire in menitue
        ]);
        $message  = 'Hello from Unimate!.' . 'OTP: ' . $otp;
        // $this->client->messages->create($mobile, [
        //     'from' => $this->from,
        //     'body' => $message,
        // ]);
        SendTwilioSMS::dispatch($stdMobile, $message);
    }
    public function verifyOTP(string $mobile, string $code, string $email)
    {
        $stdMobile = preg_replace('/^0/', '+94', $mobile);
        Log::info("verification data for sms", [
            'mobile' => $stdMobile,
            'code' => $code
        ]);
        $otp = OTP::where('mobile', $stdMobile)
            ->where('code', $code)
            ->first();

        if (!$otp) {
            throw new \Exception("Invalid OTP.");
        }

        if ($otp->is_used) {
            throw new \Exception("OTP already used.");
        }

        if (Carbon::now()->greaterThan($otp->expires_at)) {
            throw new \Exception("OTP expired.");
        }

        $otp->update([
            'is_used' => true
        ]);

        $user = User::where('email', $email)->firstOrFail();

        $user->update([
            'email_verified_at' => now(),
            'email_verified' => true
        ]);

        Auth::login($user);

        return $user;
    }
}
