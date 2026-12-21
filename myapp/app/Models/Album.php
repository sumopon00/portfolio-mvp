<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Album extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'is_shared',
        'show_all_posts_to_members',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_shared' => 'boolean',
            'show_all_posts_to_members' => 'boolean',
        ];
    }

    /**
     * 共有アルバムのメンバー（作成者は含まない）
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'album_members', 'album_id', 'user_id')->withTimestamps();
    }

    /**
     * アルバムに入っている投稿
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'album_posts', 'album_id', 'post_id')->withTimestamps();
    }
}
