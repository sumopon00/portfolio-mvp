<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Friendship;

class FriendshipPolicy
{
    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Friendship $friendship): bool
    {
        return false;
    }

    /**
     * 友達申請に返事していいか
     */
    public function respond(User $user, Friendship $friendship): bool
    {
        return $friendship->receiver_id === $user->id && $friendship->status === 'pending';
    }
}
