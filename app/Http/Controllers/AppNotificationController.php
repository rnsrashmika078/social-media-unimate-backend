<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AppNotificationController extends Controller
{
    public function getNotifications(Request $request)
    {
        try {
            $validated = $request->validate([
                'id' => 'required|integer',
            ]);
            Log::info('validated data on add friend', [
                'data' => $validated
            ]);
            $userId = $validated['id'];
            $notifications = AppNotification::with([
                'userAsReceiver:id,firstname,lastname,dp',

            ])->where('receiver_id', $userId)->latest()->limit(5)->get();

            $data = NotificationResource::collection($notifications)->toArray($request);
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
    public function clearNotification(Request $request)
    {
        try {
            $validated = $request->validate([
                'id' => 'required|integer',

            ]);
            AppNotification::where('receiver_id', $validated['id'])->delete();
            return response()->json([
                'success' => true,
                'message' => 'Notifications cleared!',
                'result' => null,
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
