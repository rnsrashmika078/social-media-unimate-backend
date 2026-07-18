<?php

namespace App\Http\Controllers;

use App\Events\PrivateChannelEvent;
use App\Events\PublicChannelEvent;
use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class WebsocketController extends Controller
{
    public function sendPrivateMessage(Request $request)
    {
        try {

            $validate = $request->validate([
                'message' => 'required|string',
                'receiver_id' => 'required|exists:users,id',
            ]);
            $sender = Auth::user();
            Log::info("catch errors", context: [
                'message' => $validate['message'],
                'receiver_id' => $validate['receiver_id']
            ]);
            $cacheKey = "notification:{$sender->id}";
            Cache::forget($cacheKey);
            event(new PrivateChannelEvent($validate['message'], $validate['receiver_id'], $sender));
            AppNotification::create(['message' => $validate['message'], 'is_read' => false, 'user_id' => $sender->id]);

            return response()->json([
                'success' => false,
                'message' => 'Message sent Successful!',
                'result' => ['user' => $sender],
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
    public function sendPublicMessage(Request $request)
    {
        try {
            $validate = $request->validate([
                'message' => 'required|string',
            ]);

            event(new PublicChannelEvent($validate['message']));
            return response()->json([
                'success' => true,
                'message' => 'Message sent Successful!',
                'result' => null,
                'errors' => null,
            ]);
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
