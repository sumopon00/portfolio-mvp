<?php

use App\Models\Friendship;
use App\Models\Post;
use App\Models\User;

test('投稿者本人は自分の投稿を見られる', function () {
    $author = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $author->id]);

    $this->actingAs($author)
        ->get(route('posts.show', $post))
        ->assertOk();
});

test('友達は全員公開の投稿を見られる', function () {
    $author = User::factory()->create();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $friend->id,
        'receiver_id' => $author->id,
    ]);
    $post = Post::factory()->create(['user_id' => $author->id]);

    $this->actingAs($friend)
        ->get(route('posts.show', $post))
        ->assertOk();
});

test('友達でない人は全員公開の投稿でも見られない', function () {
    $author = User::factory()->create();
    $other = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $author->id]);

    $this->actingAs($other)
        ->get(route('posts.show', $post))
        ->assertForbidden();
});
