<?php

namespace App\Policies;

use App\Models\Friendship;
use App\Models\Post;
use App\Models\PostTag;
use App\Models\User;
use App\Models\UserTag;

class PostPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Post $post): bool
    {
        // 自分の投稿ならみていい
        if ($post->user_id === $user->id) {
            return true;
        }

        $isFriend = Friendship::where('status', 'accepted')
            ->where(function ($query) use ($user, $post) {
                $query->where(function ($q) use ($user, $post) {
                    $q->where('requester_id', $user->id)
                        ->where('receiver_id', $post->user_id);
                })->orWhere(function ($q) use ($user, $post) {
                    $q->where('requester_id', $post->user_id)
                        ->where('receiver_id', $user->id);
                });
            })
            ->exists();
        // 友達の投稿で、公開範囲がall ならみていい
        if ($post->visibility === 'all' && $isFriend) {
            return true;
        }

        // タグ限定の投稿で、自分にそのタグがついていればみていい
        if ($post->visibility === 'tags' && $isFriend) {
            // この投稿についているタグのIDを集める
            $postTagIds = PostTag::where('post_id', $post->id)->pluck('tag_id');

            // 投稿者が自分に、そのどれかのタグをつけているか
            $hasTag = UserTag::where('user_id', $post->user_id)
                ->where('friend_id', $user->id)
                ->whereIn('tag_id', $postTagIds)
                ->exists();

            if ($hasTag) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Post $post): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Post $post): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Post $post): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Post $post): bool
    {
        return false;
    }
}
