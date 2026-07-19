<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function getUserProfile(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|integer|exists:users,id',
            ]);
            $id = $request->query('id');
            $cacheKey = "user:{$id}:profile";
            $cached = Cache::get($cacheKey);
            if (!is_null($cached)) {
                return response()->json([
                    'success' => true,
                    'message' => 'User data received from cache!',
                    'result' => ['user' => $cached],
                    'errors' => null,
                ]);
            }

            $user = User::findOrFail($id);

            // $user = User::with(['sentFriendRequests:id,firstname,lastname'])->where('id', $id)->firstOrFail();
            // $user = User::with([
            //     'sentFriendRequests' => function ($query) {
            //         // 1. Select the essential foreign keys from the friendships table
            //         $query->select('id', 'sender_id', 'receiver_id');
            //     },
            //     // 2. Nest the receiver profile loading details here
            //     'sentFriendRequests.receiver:id,firstname,lastname'
            // ])->findOrFail($id);

            Log::info('AUTH USER WITH FRIENDS', [
                'user' => $user
            ]);
            Cache::put($cacheKey, $user->toArray(),  now()->addMinutes(30));

            return response()->json([
                'success' => true,
                'message' => 'Retrieved fresh user profile data from database',
                'result' => ['user' => $user],
                'errors' => null,
            ], 200);
        } catch (ValidationException $e) {
            Log::info('validated data on AUTH USER', [
                'data' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::info('validated data on AUTHUSER', [
                'data' => $e->getMessage()
            ]);
            Log::error('getUserProfile failed', ['err' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again.',
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
    public function register(Request $request)
    {
        try {
            $fields = $request->validate([
                'firstname' => "required",
                'lastname' => 'required',
                'username' => 'required',
                'email' => 'required|email|unique:users',
                'password' => 'required|confirmed',
                'dp' => 'nullable|string'
            ]);
            $user =  User::create([
                'firstname' => $fields['firstname'],
                'lastname' => $fields['lastname'],
                'username' => $fields['username'],
                'email' =>  $fields['email'],
                'dp' =>  $fields['dp'],
                'password' => Hash::make($fields['password']),
            ]);
            return response()->json([
                'success' => true,
                'message' => 'Waiting for OTP Verification',
                'result' => ['user' => $user],
                'errors' => null,
            ], 202);
        } catch (ValidationException $e) {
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
    public function login(LoginRequest $request)
    {
        try {
            $validated = $request->validated();
            if (!Auth::attempt($validated)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials',
                    'result' => null,
                    'errors' => null
                ], 401);
            }
            $user = Auth::user();
            if (!$user->hasVerifiedEmail()) {
                return response()->json([
                    'message' => 'Redirect to verification',
                    'success' => true,
                    'isVerified' => false,
                    'result' =>  ['user' => $user],
                    'errors' => null
                ], 202);
            }
            return response()->json([
                'success' => true,
                'isVerified' => true,
                'message' => 'Successfully Logged in!',
                'result' => ['user' => $user],
                'errors' => null
            ]);
        } catch (ValidationException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'result' => null,
                'isVerified' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error("Login error", ['err' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again.',
                'result' => null,
                'isVerified' => false,
                'errors' => null,
            ], 500);
        }
    }

    public function resetPassword(Request $request)
    {
        try {

            $request->validate([
                'email' => 'required|email',
                'password' => 'required'
            ]);

            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' =>  'Cannot found  the user with this email address',
                    'result' => null,
                    'errors' => null,
                ]);
            }
            $user->password = Hash::make($request->password);
            $user->save();
            return response()->json([
                'success' => false,
                'message' => "Successfully reset the password!",
                'result' => ['user' => $user],
                'errors' => null,
            ]);
        } catch (ValidationException $e) {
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

    public function logout()
    {
        Cache::flush();
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return response()->json(['message' => 'Logged out', 'success' => true], 200);
    }
    public function user()
    {

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => "User not authenticated!",
                'result' => null,
                'errors' => null,
            ], 401);
        }
        return response()->json([
            'success' => true,
            'message' => 'Retrieved user details!',
            'result' => ['user' => Auth::user()],
            'errors' => null,
        ], 200);
    }
}
