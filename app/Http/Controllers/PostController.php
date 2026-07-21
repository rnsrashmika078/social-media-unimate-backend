<?php

namespace App\Http\Controllers;

use App\Events\PrivateChannelEvent;
use App\Events\PrivatePostChannelEvent;
use App\Models\AppNotification;
use App\Models\Post;
use App\Models\PostComments;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class PostController extends Controller
{


    public function likePost(Request $request)
    {
        try {
            $validated = $request->validate([
                'post_id' => 'required|integer',
                'user_id' => 'required|integer',
                'sender_id' => 'required|integer',
                'name' => 'required|string'
            ]);
            $user = User::findOrFail($validated['user_id']);

            if ($user->likedPosts()->where('post_id', $validated['post_id'])->exists()) {
                $user->likedPosts()->detach($validated['post_id']);
                $message = $validated['name'] . " Liked your posts";

                event(new PrivateChannelEvent($message, $validated['user_id'], $user, "friend_request"));
                AppNotification::create([
                    'sender_id' => $validated['sender_id'],
                    'receiver_id' => $validated['user_id'],
                    'type' => 'Application',
                    'message' => $message
                ]);
                return response()->json([
                    'success' => true,
                    'message' => 'You have disliked this post',
                    'result' => ['isLike' => false],
                    'errors' => null,
                ], 200);
            }

            $user->likedPosts()->attach($validated['post_id']);
            $message = $validated['name'] . " disliked your posts";

            event(new PrivateChannelEvent($validated['name'] . " Disliked your pots", $validated['user_id'], $user, "friend_request"));
            AppNotification::create([
                'sender_id' => $validated['sender_id'],
                'receiver_id' => $validated['user_id'],
                'type' => 'Application',
                'message' => $message
            ]);

            return response()->json([
                'success' => true,
                'message' => 'You have liked this post',
                'result' => ['isLike' => true],
                'errors' => null,
            ], 200);
            // return response()->json([
            //     'success' => true,
            //     'message' => 'You have disliked this post',
            //     'result' => ['isLike' => false],
            //     'errors' => null,
            // ], 200);
        } catch (ValidationException $e) {
            Log::info('like post error', [
                'data' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'result' => null,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::info('like post error', [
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
    public function getLikeByPostId($post_id)
    {
        try {
            $likes = Post::with('likedByUsers')->findOrFail($post_id);
            return response()->json([
                'success' => true,
                'message' => 'get likes user of this post',
                'result' => ['likes' => $likes],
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

    public function commentPost(Request $request)
    {
        try {
            $validated = $request->validate([
                'comment' => 'required|string',
                'user_id' => 'required|integer',
                'post_id' => 'required|integer',
            ]);
            $post = Post::findOrFail($validated['post_id']);
            PostComments::create([
                'post_id' => $validated['post_id'],
                'user_id' =>  $validated['user_id'],
                'comment' => $validated['comment']
            ]);
            return response()->json([
                'success' => true,
                'message' => 'You have Commented on this post',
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
    public function getCommentByPostId(Request $request)
    {
        try {
            $validated = $request->validate([
                'post_id' => 'required|integer'
            ]);
            $comments = PostComments::with(['user'])->where('post_id', $validated['post_id'])->get();

            Log::info("comments", [
                'comments' => $comments
            ]);
            return response()->json([
                'success' => true,
                'message' => 'all comments are received belong to the post',
                'result' => ['comments' => $comments],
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
    public function getPostsByMe($id)
    {

        try {
            $allPosts = Post::with(['user', 'likedByUsers', 'comments.user'])
                ->where('user_id', $id)
                ->get();
            return response()->json([
                'message' => 'Retried all posts successfully!',
                'success' => true,
                'result' => ['posts' => $allPosts],
                'errors' => null,
            ]);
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
    public function getPosts(Request $request)
    {
        try {
            // $validated = $request->validate([

            // ])
            $page = $request->query('page', 1);
            $perPage = $request->query('limit', 5);

            $userId = $request->query('userId', null);
            $postsQuery = Post::with(['user', 'likedByUsers:id'])
                ->withCount('comments', 'likedByUsers')
                ->orderBy('created_at', 'desc');

            if ($userId) {
                $postsQuery->where('user_id', $userId);
            }

            $posts = $postsQuery->paginate(
                $perPage,
                ['*'],
                'page',
                $page
            );


            // $allPosts = Post::with(['user', 'likedByUsers:id'])->when($userId, function ($query) use ($userId) {
            //     $query->where('user_id', $userId);
            // })->withCount('comments', 'likedByUsers')->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);
            return response()->json([
                'message' => 'Retrieved all posts successfully!',
                'result' => $posts->items(),
                'hasMore' => $posts->hasMorePages(),
                'currentPage' => $posts->currentPage(),
                'success' => true,
                'errors' => null
            ]);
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
    public function addPost(Request $request)
    {
        try {

            $data = $request->validate([
                'content' => 'required',
                'attachment' => 'nullable',
                'user_id' => 'required',
                // 'likes_count' => 'required',
                // 'comments_count' => 'required'

            ]);
            $post = Post::create($data);

            return response()->json([
                'message' => 'Post added successfully!',
                'success' => true,
                'result' => ['post' => $post,],
                'errors' => null,
            ]);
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
    public function updatePost(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'content' => 'nullable|string',
                'attachment' => 'nullable'
            ]);

            $post = Post::findOrFail($id);
            $post->update($data);

            return response()->json([
                'message' => 'Post updated successfully!',
                'success' => true,
                'result' => ['post' => $post,],
                'errors' => null,
            ]);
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
    public function deletet($id)
    {
        try {
            $post = Post::findOrFail($id);
            $post->delete();

            return response()->json([
                'message' => 'Post deleted successfully!',
                'success' => true,
                'result' => null,
                'errors' => null,
            ]);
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
}
