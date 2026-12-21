<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\AlbumMember;
use App\Models\Friendship;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AlbumController extends Controller
{
    public function index()
    {
        $myAlbums = Album::where('user_id', auth()->id())->get();

        $friendAlbumIds = AlbumMember::where('user_id', auth()->id())
            ->pluck('album_id');

        $friendAlbums = Album::whereIn('id', $friendAlbumIds)->get();

        return view('albums.index', compact('myAlbums', 'friendAlbums'));
    }

    public function create()
    {
        $friends = Friendship::where(function ($query) {
            $query->where('requester_id', auth()->id())
                ->orWhere('receiver_id', auth()->id());
        })
            ->where('status', 'accepted')
            ->get();

        return view('albums.create', compact('friends'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_shared' => ['required', 'boolean'],
            'show_all_posts_to_members' => ['nullable', 'boolean'],
            'friend_id' => ['nullable', 'array'],
            'friend_id.*' => [Rule::in(auth()->user()->friendIds()->all())],
        ]);

        $isShared = (bool) $validated['is_shared'];

        $album = Album::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'is_shared' => $isShared,
            // 「全部見せる」は共有アルバムでのみ意味があるので、個人アルバムでは常に false
            'show_all_posts_to_members' => $isShared && $request->boolean('show_all_posts_to_members'),
        ]);

        if ($isShared && ! empty($validated['friend_id'])) {
            $album->members()->attach($validated['friend_id']);
        }

        return redirect()->route('albums.index');
    }

    // public function addMember(string $id)
    // {
    //     $album = Album::find($id);
    //     $friends = Friendship::where(function($query) {
    //         $query->where('requester_id', auth()->id())
    //               ->orWhere('receiver_id', auth()->id());
    //     })
    //     ->where('status', 'accepted')
    //     ->get();

    //     return view('albums.addMember', compact('album', 'friends'));
    // }

    // public function storeMember(Request $request, string $id)
    // {
    //     AlbumMember::create([
    //         'album_id' => $id,
    //         'user_id' => $request->friends,
    //     ]);

    //     return redirect()->route('albums.show', $id);
    // }

    public function show(Album $album)
    {
        Gate::authorize('view', $album);

        // 閲覧ルール（visibleTo）を通した投稿だけを表示する。
        // 「メンバーに全部見せる」設定のアルバムは、visibleTo の条件④で全件見える
        $posts = Post::visibleTo(auth()->user())
            ->whereHas('albums', function ($query) use ($album) {
                $query->whereKey($album->id);
            })
            ->get();

        return view('albums.show', compact('album', 'posts'));
    }

    public function destroy(Album $album)
    {
        Gate::authorize('delete', $album);

        $album->delete();

        return redirect()->route('albums.index');
    }
}
