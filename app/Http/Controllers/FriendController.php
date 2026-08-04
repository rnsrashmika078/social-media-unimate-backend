<?php

namespace App\Http\Controllers;

use App\Events\PrivateChannelEvent;
use App\Http\Resources\FriendsResource;
use App\Models\AppNotification;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class FriendController extends Controller
{
    public function searchFriend(Request $request)
    {
        try {
            $validated = $request->validate(['searchQuery' => 'required']);
            $searchQuery = $validated['searchQuery'];
            // $friends = User::where('firstname', 'LIKE', "%{$searchQuery}%")->orWhere('lastname', 'LIKE', "%{$searchQuery}%")->get();
            $user = Auth::user();
            $userId = $user->id;

            $friends = User::where(function ($query) use ($searchQuery) {
                $query->where('firstname', 'LIKE', "%{$searchQuery}%")
                    ->orWhere('lastname', 'LIKE', "%{$searchQuery}%");
            })
                ->where('id', '!=', $userId)
                ->withExists([
                    'sentFriendRequests as is_friend' => function ($query) use ($userId) {
                        $query->where('receiver_id', $userId)
                            ->where('status', 'accepted');
                    },
                    'receivedFriendRequests as is_friend_2' => function ($query) use ($userId) {
                        $query->where('sender_id', $userId)
                            ->where('status', 'accepted');
                    }
                ])
                ->get();

            Log::info("Friends data", [
                'friend' => $friends
            ]);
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
                'message' => 'required|string',
                'receiver_id' => 'required',
            ]);


            Log::info('validated data on add friend', [
                'data' => $validate
            ]);

            $user = Auth::user();
            $user_id = $user->id;
            $receiver_id = $validate['receiver_id'];

            // $cacheKeyUserProfile = "user:{$user->id}:profile";
            // Cache::forget($cacheKeyUserProfile);
            // $cacheKeyUserProfile = null;

            $isExist = Friendship::where(function ($query) use ($user_id, $receiver_id) {
                $query->where('sender_id', $user_id)->where('receiver_id', $receiver_id);
            })->orWhere(function ($query) use ($user_id, $receiver_id) {
                $query->where('receiver_id',  $user_id)->where('sender_id', $receiver_id);
            })->exists();
            if ($isExist) return response()->json([
                'success' => true,
                'message' => 'You already have a friend request from this person',
                'result' => null,
                'errors' => null,
            ], 200);

            event(new PrivateChannelEvent($validate['message'], $validate['receiver_id'], $user));

            AppNotification::create(
                [
                    'message' => $validate['message'],
                    'sender_id' => $user->id,
                    'receiver_id' => $receiver_id,
                    'type' => 'friend-request'
                ]
            );

            $cacheKey = "notification:{$user->id}";
            Cache::forget($cacheKey);

            Friendship::create([
                'sender_id' => $user->id,
                'receiver_id' => $validate['receiver_id'],
                'status' => 'pending',
            ]);
            return response()->json([
                'success' => true,
                'message' => 'Friend request sent successfully!',
                'result' => null,
                'errors' => null,
            ], 200);
        } catch (ValidationException $e) {
            Log::info('validated data on add friend', [
                'data' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::info('validated data on add friend', [
                'data' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' =>  $e->getMessage(),
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
    public function getFriends(Request $request) //friends with status ( weather ther are accept the reqeust or not )
    {
        try {
            $validate = $request->validate([
                'user_id' => 'required|integer',
            ]);

            $user = Friendship::with([
                'sender:id,firstname,lastname',
                'receiver:id,firstname,lastname'
            ])->where('sender_id', $validate['user_id'])->orWhere('receiver_id', $validate['user_id'])->get();
            $data = FriendsResource::collection($user)->toArray($request);

            return response()->json([
                'success' => true,
                'message' => 'Received all friends!',
                'result' => ['friends' => $data],
                'errors' => null,
            ], 200);
        } catch (ValidationException $e) {
            Log::info('validated data on get friend', [
                'data' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::info('validated data on get friend', [
                'data' => $e->getMessage()
            ]);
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
                'id' => 'required|integer',
                'receiver_id' => 'required|integer',
                'name' => 'required|string',
            ]);

            $friendship = Friendship::findOrFail($validate['id']);
            $friendship->update([
                'status' => 'accepted'
            ]);
            $user = Auth::user();
            $cacheKey = "notification:{$user->id}";
            Cache::forget($cacheKey);
            event(new PrivateChannelEvent("Your friend request accepted by " . $validate['name'], $validate['receiver_id'], $user));
            return response()->json([
                'success' => true,
                'message' => 'You have accepted the friend request',
                'result' => null,
                'errors' => null,
            ], 200);
        } catch (ValidationException $e) {
            Log::info('accept friend requets ', [
                'data' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::info('accept friend requets ', [
                'data' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again.',
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
}
