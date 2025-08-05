<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PostController extends Controller
{
    public function index()
    {
        try{
            $user = Auth::user();
            throw_if(!$user, new AuthorizationException);

            $posts = Post::published()->paginate(20);
            
            return new PostResource(true, 'List Data Posts', $posts);
         }catch (\Throwable $throwable) {
            return new PostResource(false, $throwable->getMessage(), null);
        }
    }

    public function show($id)
    {
        try{
            $user = Auth::user();
            throw_if(!$user, new AuthorizationException);

            $post = Post::find($id);

            throw_if(!$post, new \Exception('Data not found!'));

            throw_if(
                $post->state === PostStatus::Draft->value || $post->state === PostStatus::Scheduled->value,
                new \Exception('Data not found!')
            );

            return new PostResource(true, 'Detail Data post!', $post);
        }catch (\Throwable $throwable) {
            return new PostResource(false, $throwable->getMessage(), null);
        }
    }

    public function store(Request $request)
    {
        try{
            $user = Auth::user();
            throw_if(!$user, new AuthorizationException);
            
            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'published_at' => 'nullable|date'
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors(), 422);
            }
            
            $post = Post::create([
                'title'         => $request->title,
                'description'   => $request->description,
                'author_id' => $user->id,
                'published_at' => $request->published_at,
                'state' => $request->published_at ? PostStatus::Scheduled->value : PostStatus::Draft->value,
            ]);

            return new PostResource(true, 'Successfully create data!', $post);
        }catch (\Throwable $throwable) {
            return new PostResource(false, $throwable->getMessage(), null);
        }
    }

    public function update(Request $request, $id)
    {
        try{
            $user = Auth::user();
            throw_if(!$user, new AuthorizationException);

            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'published_at' => 'nullable|date'
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors(), 422);
            }

            $post = Post::find($id);

            throw_if($user->id !== $post->author_id, new \Exception('Only author can edit post!')); 

            $post->update([
                'title'         => $request->title,
                'description'   => $request->description,
                'published_at' => $request->published_at,
                'state' => $request->published_at ? PostStatus::Scheduled->value : PostStatus::Draft->value,
            ]);

            return new PostResource(true, 'Succesfully update data!', $post);
        }catch (\Throwable $throwable) {
            return new PostResource(false, $throwable->getMessage(), null);
        }
    }

    public function destroy($id)
    {
        try{
            $user = Auth::user();
            throw_if(!$user, new AuthorizationException);

            $post = Post::find($id);

            throw_if(!$post, new \Exception('Data not found!'));

            throw_if($user->id !== $post->author_id, new \Exception('Only author can delete post!')); 

            $post->delete();

            return new PostResource(true, 'Sucessfully deleted post!', null);
        }catch (\Throwable $throwable) {
            return new PostResource(false, $throwable->getMessage(), null);
        }
    }
}
