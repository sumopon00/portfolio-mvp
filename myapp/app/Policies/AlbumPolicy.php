<?php

namespace App\Policies;

use App\Models\Album;
use App\Models\User;

class AlbumPolicy
{
    /**
     * アルバムを閲覧してよいか（持ち主かメンバー）
     */
    public function view(User $user, Album $album): bool
    {
        if ($album->user_id === $user->id) {
            return true;
        }

        return $album->members()->where('users.id', $user->id)->exists();
    }

    /**
     * アルバムを削除してよいか（持ち主のみ）
     */
    public function delete(User $user, Album $album): bool
    {
        return $album->user_id === $user->id;
    }
}
