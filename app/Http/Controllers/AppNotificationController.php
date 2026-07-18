<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class AppNotificationController extends Controller
{
    public function getNotifications(Request $request)
    {
        try {
            $validated = $request->validate([
                'id' => 'required|integer',
            ]);
            $userId = $validated['id'];
            $cacheKey = "notification:{$userId}";
            $cached = Cache::get($cacheKey);

            if (!is_null($cached)) {
                return response()->json([
                    'success' => true,
                    'message' => 'notifications received from cache!',
                    'result' => ['notification' => $cached],
                    'errors' => null,
                ]);
            }
            $notifications = AppNotification::where('user_id', $userId)->latest()->limit(5)->get();
            Cache::put($cacheKey, $notifications->toArray(), now()->addHour());
            return response()->json([
                'success' => true,
                'message' => 'notifications received from database',
                'result' => ['notification' => $notifications],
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
                'message' =>  $e->getMessage(),
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
}
