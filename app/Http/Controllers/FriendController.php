<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class FriendController extends Controller
{
    public function searchFriend(Request $request)
    {
        try {
            $searchQuery = $request->query('searchQuery');
            Log::info("serach query", [
                'search query' => $searchQuery
            ]);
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
}
