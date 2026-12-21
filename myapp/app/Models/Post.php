<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'image_path',
        'caption',
        'visibility',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'post_tags', 'post_id', 'tag_id');
    }

    public function albums()
    {
        return $this->belongsToMany(Album::class, 'album_posts', 'post_id', 'album_id');
    }

    /**
     * 指定したユーザーが閲覧できる投稿だけに絞り込む
     */
    public function scopeVisibleTo(EloquentBuilder $query, User $user): void
    {
        $friendIds = $user->friendIds();

        $query->where(function ($query) use ($user, $friendIds) {
            $query->where('user_id', $user->id)
                ->orWhere(function ($q) use ($friendIds) {
                    $q->whereIn('user_id', $friendIds)
                        ->where('visibility', 'all');
                })
                ->orWhere(function ($q) use ($user, $friendIds) {
                    $q->whereIn('user_id', $friendIds)
                        ->where('visibility', 'tags')
                        ->whereHas('tags.userTags', function ($q) use ($user) {
                            $q->where('friend_id', $user->id)
                                ->whereColumn('user_tags.user_id', 'posts.user_id');
                        });
                })
                // ④ 「メンバーに全部見せる」設定の共有アルバムに入っていて、自分がその持ち主かメンバー
                ->orWhereHas('albums', function ($q) use ($user) {
                    $q->where('is_shared', true)
                        ->where('show_all_posts_to_members', true)
                        ->where(function ($q) use ($user) {
                            $q->where('albums.user_id', $user->id)
                                ->orWhereHas('members', function ($q) use ($user) {
                                    $q->where('users.id', $user->id);
                                });
                        });
                });
        });
    }
}
