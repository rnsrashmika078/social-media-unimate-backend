<?php

namespace App\Http\Controllers;

use App\Services\OTPService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OTPController extends Controller
{
    private OTPService $otpService;

    public function __construct(OTPService $otpService)
    {
        $this->otpService = $otpService;
    }
    public function generateOTP(Request $request)

    {
        try {
            $validate = $request->validate([
                'email' => 'required',
                'username' => 'required'
            ]);
            Log::info("username and email ", [
                "validate" => $validate,

            ]);
            $this->otpService->sendOTP($validate['email'], $validate['username']);

            return response()->json([
                'success' => true,
                "message" => "OTP has been sent to your email!",
                'result' => null,
                'errors' => null,
            ], 200);
        } catch (ValidationException $e) {
            Log::info("catch errors", context: ['err' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again.',
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
    public function verifyOTP(Request $request)
    {
        $validate = $request->validate([
            'email' => 'required|email|exists:users,email',
            'code' => 'required|numeric|digits:6',
        ]);

        try {

            $user = $this->otpService->verifyOTP(
                $validate['email'],
                $validate['code']
            );
            return response()->json([
                "success" => false,
                "message" => "Verification Successful!",
                "result" => Auth::user(),
                "errors" => null,

            ], 200);
        } catch (ValidationException $e) {
            Log::info("catch errors", context: ['err' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again.',
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
}
