<?php

namespace App\Http\Controllers;

use App\Events\PrivateChannelEvent;
use App\Http\Resources\CommentResource;
use App\Http\Resources\PostResource;
use App\Models\AppNotification;
use App\Models\Post;
use App\Models\PostComments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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
                'name' => 'required|string',
                'is_my_post' => 'required|boolean'
            ]);
            $user = Auth::user();
            $post = Post::findOrFail($validated['post_id']);

            $message = $validated['name'] . " react your posts";

            $isExists = $post->likedByUsers()->where('user_id', $user->id)->exists();
            $post->likedByUsers()->toggle($user->id);
            $create = !$validated['is_my_post'] && !$isExists && AppNotification::create([
                'sender_id' => $validated['sender_id'],
                'receiver_id' => $validated['user_id'],
                'type' => 'post-notification-like',
                'message' => $message
            ]);
            $exec = !$validated['is_my_post'] && !$isExists && event(new PrivateChannelEvent($message, $validated['user_id'], $user));

            //    clear cache
            $cacheKey = "notification:{$user->id}";
            Cache::forget($cacheKey);


            return response()->json([
                'success' => true,
                'message' => 'you have reacted',
                'result' => ['isLike' => true],
                'errors' => null,
            ], 200);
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
                'post_owner' => 'required|integer',
                'name' => 'required|string',
                'is_my_post' => 'required|boolean',
            ]);
            $post = Post::findOrFail($validated['post_id']);
            PostComments::create([
                'post_id' => $validated['post_id'],
                'user_id' =>  $validated['user_id'],
                'comment' => $validated['comment']
            ]);
            $message = $validated['name'] . " comment on your post";
            if (!$validated['is_my_post']) {
                event(new PrivateChannelEvent($message, $validated['post_owner'], null));
                AppNotification::create([
                    'sender_id' => $validated['user_id'],
                    'receiver_id' => $validated['post_owner'],
                    'type' => 'post-notification-comment',
                    'message' => $message
                ]);
            }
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
                'result' => ['comments' => CommentResource::collection($comments)],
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
            Log::info("POSTS", [
                'posts' => $posts->items()
            ]);
            // return response()->json([
            //     'message' => 'Retrieved all posts successfully!',
            //     // 'result' => $posts->items(),
            //     'result' => PostResource::collection($posts->items()),
            //     'hasMore' => $posts->hasMorePages(),
            //     'currentPage' => $posts->currentPage(),
            //     'success' => true,
            //     'errors' => null
            // ]);
            return response()->json([
                'message' => 'Retrieved all posts successfully!',
                'result' => PostResource::collection($posts->items())->toArray($request),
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
    public function delete(Request $request)
    {
        try {
            $validate = $request->validate([
                'post_id' => 'required|integer'
            ]);

            $post = Post::where('id', $validate['post_id'])->delete();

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
