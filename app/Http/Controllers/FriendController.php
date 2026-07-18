<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class FriendController extends Controller
{
    public function searchFriend(Request $request)
    {
        try {
            $validated = $request->validate(['searchQuery' => 'required']);
            $searchQuery = $validated['searchQuery'];
            $friends = User::where('firstname', 'LIKE', "%{$searchQuery}%")->orWhere('lastname', 'LIKE', "%{$searchQuery}%")->get();
            if ($friends->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No Matching user found!',
                    'result' => null,
                    'errors' => null,
                ], 200);
            }
            return response()->json([
                'success' => true,
                'message' => 'Result found!',
                'result' => ['user' => $friends],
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
    public function addFriend(Request $request)
    {
        try {
            $validate = $request->validate([
                'receiver_id' => 'required',
            ]);
            $user = Auth::user();
            $user_id = $user->id;
            $receiver_id = $validate['receiver_id'];
            $isExist = Friendship::where(function ($query) use ($user_id, $receiver_id) {
                $query->where('sender_id', $user_id)->where('receiver_id', $receiver_id);
            })->orWhere(function ($query) use ($user_id, $receiver_id) {
                $query->where('receiver_id', operator: $user_id)->where('sender_id', $receiver_id);
            })->exists();
            if ($isExist) return response()->json([
                'success' => true,
                'message' => 'You already have a friend request from this person',
                'result' => null,
                'errors' => null,
            ], 200);
            Friendship::create([
                'sender_id' => $user->id,
                'receiver_id' => $validate['receiver_id'],
                'status' => 'pending',
            ]);
            return response()->json([
                'success' => true,
                'message' => 'Friend request sent succesfully!',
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
            Log::info("catch errors", context: ['err' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' =>  $e->getMessage(),
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
    public function getRequests(Request $request)
    {
        try {
            // $validate = $request->validate([
            //     'receiver_id' => 'required',
            // ]);

            $requests = Friendship::with('sender')->where('receiver_id', 2)->where('status', 'pending')->get();
            return response()->json([
                'success' => true,
                'message' => 'Received all request received to you!',
                'result' => ['requests' => $requests],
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
    public function sendRequests(Request $request)
    {
        try {
            $validate = $request->validate([
                'receiver_id' => 'required',
            ]);

            $sendRequest = Friendship::with('sender')->where('sender_id', $validate['request_id'])->where('status', 'pending')->get();
            return response()->json([
                'success' => true,
                'message' => 'Received all sent request by you!',
                'result' => ['requests' => $sendRequest],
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
    public function acceptRequest(Request $request)
    {
        try {
            $validate = $request->validate([
                'receiver_id' => 'required',
            ]);

            Friendship::with('receiver')->where('receiver_id', 1)->where('status', 'pending')->update(['status' => 'accept']);
            return response()->json([
                'success' => true,
                'message' => 'Received Request Accepted!',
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
}
