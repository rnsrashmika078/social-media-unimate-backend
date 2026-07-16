<?php

namespace App\Http\Controllers;

use App\Services\EmailService;
use App\Services\SMSService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Auth as FacadesAuth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VerificationController extends Controller
{
    public function __construct(protected SMSService $smsService, protected EmailService $emailService) {}
    public function send(Request $request)
    {
        try {
            $validate = $request->validate([
                'media_type' => 'required|in:Mobile,Email',
                'mobile' => 'required_if:media_type,Mobile',
                'email' => 'required_if:media_type,Email',
            ]);

            if ($validate['media_type'] === "Mobile") {
                $this->smsService->sendOTP($validate['mobile']);
            } else {
                $this->emailService->sendOTP($validate['email']);
            }

            return response()->json([
                'success' => true,
                'message' => $validate['media_type'] === "Mobile" ? 'OTP has been sent to your phone number' :  'OTP has been sent to your email',
                'result' => $validate,
                'errors' => null,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }

    public function verify(Request $request)
    {

        try {
            $validate = $request->validate([
                'mobile' => 'required_if:media_type,Mobile',
                'email' => 'required_if:media_type,Email',
                'media_type' => 'required|in:Mobile,Email',
                'code' => 'required|numeric|digits:6',
            ]);


            if ($validate['media_type'] === "Mobile") {
                $this->smsService->verifyOTP(
                    $validate['mobile'],
                    $validate['code'],
                    $validate['email']
                );
                return response()->json([
                    "success" => true,
                    "message" => "Verification Successful!",
                    "result" => Auth::user(),
                    "errors" => null,

                ], 200);
            } else {
                Log::info("validated data", [
                    'validate' => $validate
                ]);
                $this->emailService->verifyOTP(
                    $validate['email'],
                    $validate['code']
                );
                return response()->json([
                    "success" => true,
                    "message" => "Verification Successful!",
                    "result" => Auth::user(),
                    "errors" => null,

                ], 200);
            }
        } catch (ValidationException $e) {
            // Log::info("catch errors", context: ['err' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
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
