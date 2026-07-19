<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AppNotificationController extends Controller
{
    public function getNotifications(Request $request)
    {
        try {
            $validated = $request->validate([
                'id' => 'required|integer',
                'noCache' => 'required|string',
            ]);


            Log::info('validated data on add friend', [
                'data' => $validated
            ]);
            $userId = $validated['id'];
            $cacheKey = "notification:{$userId}";
            $cached = Cache::get($cacheKey);
            if (($validated['noCache'] === "required")) {
                Cache::forget($cached);
                $cached = null;
            }
            if (!is_null($cached)) {
                return response()->json([
                    'success' => true,
                    'message' => 'notifications received from cache!',
                    'result' => ['notification' => $cached],
                    'errors' => null,
                ]);
            }
            $notifications = AppNotification::with([
                'userAsReceiver:id,firstname,lastname,dp',
                'userAsSender:id,firstname,lastname,dp'
            ])->where('sender_id', $userId)->orWhere('receiver_id', $userId)->latest()->limit(5)->get();

            $data = NotificationResource::collection($notifications)->toArray($request);
            Cache::put($cacheKey, $data, now()->addHour());
            return response()->json([
                'success' => true,
                'message' => 'notifications received from database',
                'result' => ['notification' => $data],
                'errors' => null,
            ], 200);
        } catch (ValidationException $e) {
            Log::info('error', [
                'message' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::info('error', [
                'message' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' =>  $e->getMessage(),
                'result' => null,
                'errors' => null,
            ], 500);
        }
    }
}
