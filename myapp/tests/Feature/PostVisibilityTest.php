<?php

use App\Models\Friendship;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\UserTag;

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

test('投稿者にタグをつけられた友達はタグ限定の投稿を見られる', function () {
    $author = User::factory()->create();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $friend->id,
        'receiver_id' => $author->id,
    ]);

    $tag = Tag::factory()->create(['user_id' => $author->id]);
    UserTag::factory()->create([
        'user_id' => $author->id,
        'friend_id' => $friend->id,
        'tag_id' => $tag->id,
    ]);

    $post = Post::factory()->create([
        'user_id' => $author->id,
        'visibility' => 'tags',
    ]);
    $post->tags()->attach($tag);

    $this->actingAs($friend)
        ->get(route('posts.show', $post))
        ->assertOk();
});

test('タグを付けられていない友達はタグ限定の投稿は見られない', function () {
    $author = User::factory()->create();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $friend->id,
        'receiver_id' => $author->id,
    ]);

    $tag = Tag::factory()->create(['user_id' => $author->id]);
    UserTag::factory()->create([
        'user_id' => $author->id,
        'friend_id' => User::factory()->create()->id,   // 別の友達に付けた
        'tag_id' => $tag->id,
    ]);

    $post = Post::factory()->create([
        'user_id' => $author->id,
        'visibility' => 'tags',
    ]);
    $post->tags()->attach($tag);

    $this->actingAs($friend)
        ->get(route('posts.show', $post))
        ->assertForbidden();
});

test('投稿者のタグを自分で自分に付けてもタグ限定の投稿は見られない', function () {
    $author = User::factory()->create();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $friend->id,
        'receiver_id' => $author->id,
    ]);

    $tag = Tag::factory()->create(['user_id' => $author->id]);
    UserTag::factory()->create([
        'user_id' => $friend->id,
        'friend_id' => $friend->id,
        'tag_id' => $tag->id,
    ]);

    $post = Post::factory()->create([
        'user_id' => $author->id,
        'visibility' => 'tags',
    ]);
    $post->tags()->attach($tag);

    $this->actingAs($friend)
        ->get(route('posts.show', $post))
        ->assertForbidden();
});
