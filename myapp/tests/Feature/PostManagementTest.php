<?php

use App\Models\Friendship;
use App\Models\Post;
use App\Models\User;

test('友達は他人の投稿を更新できない', function () {
    $author = User::factory()->create();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $friend->id,
        'receiver_id' => $author->id,
    ]);
    $post = Post::factory()->create(['user_id' => $author->id, 'caption' => '元の文章']);

    $this->actingAs($friend)
        ->put(route('posts.update', $post), [
            'caption' => '書き換えた',
            'visibility' => 'all',
        ])
        ->assertForbidden();

    expect($post->fresh()->caption)->toBe('元の文章');
});

test('友達は他人の投稿を削除できない', function () {
    $author = User::factory()->create();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $friend->id,
        'receiver_id' => $author->id,
    ]);
    $post = Post::factory()->create(['user_id' => $author->id]);

    $this->actingAs($friend)
        ->delete(route('posts.destroy', $post))
        ->assertForbidden();

    $this->assertModelExists($post);
});

test('投稿者本人は自分の投稿を削除できる', function () {
    $author = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $author->id]);

    $this->actingAs($author)
        ->delete(route('posts.destroy', $post))
        ->assertRedirect(route('posts.index'));

    $this->assertModelMissing($post);
});
