<?php

namespace App\Http\Controllers;

use App\Models\UserTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserTagController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tag_id' => ['required', Rule::exists('tags', 'id')->where('user_id', auth()->id())],
            'friend_id' => ['required', Rule::in(auth()->user()->friendIds()->all())],
        ]);

        $exists = UserTag::where('user_id', auth()->id())
            ->where('friend_id', $validated['friend_id'])
            ->where('tag_id', $validated['tag_id'])
            ->exists();

        if ($exists) {
            return redirect()->route('friends.index');
        }

        UserTag::create([
            'user_id' => auth()->id(),
            'friend_id' => $validated['friend_id'],
            'tag_id' => $validated['tag_id'],
        ]);

        return redirect()->route('friends.index');
    }

    public function destroy(UserTag $userTag)
    {
        Gate::authorize('delete', $userTag);

        $userTag->delete();

        return redirect()->route('friends.index');
    }
}
