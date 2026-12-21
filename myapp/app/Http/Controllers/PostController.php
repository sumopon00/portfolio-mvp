<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\AlbumMember;
use App\Models\AlbumPost;
use App\Models\Post;
use App\Models\PostTag;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $posts = Post::visibleTo(auth()->user())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('posts.index', compact('posts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $allAlbums = $this->postableAlbums();

        $tags = Tag::where('user_id', auth()->id())->get();

        return view('posts.create', compact('allAlbums', 'tags'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'visibility' => ['required', Rule::in(['all', 'tags'])],
            'tag_id' => ['nullable', 'array'],
            'tag_id.*' => [Rule::exists('tags', 'id')->where('user_id', auth()->id())],
            'album_id' => ['nullable', Rule::in($this->postableAlbums()->pluck('id')->all())],
        ]);

        $imagePath = $request->file('image')->store('posts', 'public');

        $post = Post::create([
            'user_id' => auth()->id(),
            'image_path' => $imagePath,
            'caption' => $validated['caption'] ?? null,
            'visibility' => $validated['visibility'],
        ]);

        $albumId = $validated['album_id'] ?? null;

        if ($albumId) {
            AlbumPost::create([
                'album_id' => $albumId,
                'post_id' => $post->id,
            ]);
        }

        foreach ($validated['tag_id'] ?? [] as $tagId) {
            PostTag::create([
                'post_id' => $post->id,
                'tag_id' => $tagId,
            ]);
        }

        return redirect()->route('posts.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Post $post)
    {
        Gate::authorize('view', $post);

        return view('posts.show', compact('post'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Post $post)
    {
        Gate::authorize('update', $post);

        $tags = Tag::where('user_id', auth()->id())->get();
        $selectedTagIds = PostTag::where('post_id', $post->id)->pluck('tag_id')->toArray();

        return view('posts.edit', compact('post', 'tags', 'selectedTagIds'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Post $post)
    {
        Gate::authorize('update', $post);

        $validated = $request->validate([
            'image' => ['nullable', 'image', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'visibility' => ['required', Rule::in(['all', 'tags'])],
            'tag_id' => ['nullable', 'array'],
            'tag_id.*' => [Rule::exists('tags', 'id')->where('user_id', auth()->id())],
        ]);

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('posts', 'public');
            $post->image_path = $imagePath;
        }

        $post->caption = $validated['caption'] ?? null;
        $post->visibility = $validated['visibility'];
        $post->save();

        PostTag::where('post_id', $post->id)->delete();

        foreach ($validated['tag_id'] ?? [] as $tagId) {
            PostTag::create([
                'post_id' => $post->id,
                'tag_id' => $tagId,
            ]);
        }

        return redirect()->route('posts.show', $post->id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Post $post)
    {
        Gate::authorize('delete', $post);

        $post->delete();

        return redirect()->route('posts.index');
    }

    /**
     * ログイン中のユーザーが投稿を入れて良いアルバム（自分のアルバム + メンバーになっているアルバム）
     */
    private function postableAlbums(): Collection
    {
        $albums = Album::where('user_id', auth()->id())->get();
        $friendAlbumIds = AlbumMember::where('user_id', auth()->id())
            ->pluck('album_id');
        $friendAlbums = Album::whereIn('id', $friendAlbumIds)->get();

        return $albums->merge($friendAlbums);
    }
}
