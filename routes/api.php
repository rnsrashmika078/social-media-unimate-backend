<?php

use App\Http\Controllers\AppNotificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\TwilioController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\WebsocketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// authentication ( register , login , reset_password )
Route::prefix('v1/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/reset_password', [AuthController::class, 'resetPassword']);
});

// santucm guard
Route::prefix('v1/auth')->middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
});



Route::prefix('v1/user')->group(function () {
    Route::get('/user-profile', [AuthController::class, 'getUserProfile']);
});


Route::prefix('v1/post')->group(function () {
    Route::post('/add', [PostController::class, 'addPost']);
    Route::get('/{id}', action: [PostController::class, 'getPostsByMe']);
    Route::get('/', action: [PostController::class, 'getPosts']);
    Route::delete('/{id}', action: [PostController::class, 'deletePost']);
    Route::put('/{id}', action: [PostController::class, 'updatePost']);
    Route::post('/like/{post_id}/{user_id}', [PostController::class, 'likePost']);
    Route::get('/like/{post_id}', [PostController::class, 'getLikeByPostId']);
    Route::post('/comment/{post_id}/{user_id}', [PostController::class, 'commentPost']);
    Route::get('/comment/{post_id}', [PostController::class, 'getCommentByPostId']);
})->middleware('auth:sanctum');


Route::prefix('v1/otp')->group(function () {
    Route::post('/send', [VerificationController::class, 'send'])->middleware('throttle:otp');
    Route::post('/verify', [VerificationController::class, 'verify'])->middleware('throttle:otp');
});


Route::prefix('v1/realtime/private')->middleware('auth:sanctum')->group(function () {
    Route::post('/', [WebsocketController::class, 'sendPrivateMessage']);
});
Route::post('/v1/realtime/public', [WebsocketController::class, 'sendPublicMessage']);

// for notification
Route::prefix('v1/notification')->group(function () {
    Route::get('/', [AppNotificationController::class, 'getNotifications']);
});
Route::post('/v1/realtime/public', [WebsocketController::class, 'sendPublicMessage']);


Route::middleware('auth:sanctum')->prefix('v1/friends')->group(function () {
    Route::get('/', [FriendController::class, 'searchFriend']);
    Route::post('/add', [FriendController::class, 'addFriend']);
    Route::get('/list', [FriendController::class, 'getFriends']);
    // Route::get('/', [FriendController::class, 'sendRequests']);
    Route::put('/accept', [FriendController::class, 'acceptRequest']);
});

//flush cache
Route::get('/flush', function () {
    Cache::flush();
});
