<?php

use App\Models\Friendship;
use App\Models\Tag;
use App\Models\User;
use App\Models\UserTag;

test('作成者は自分のタグを削除できる', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->delete(route('tags.destroy', $tag))
        ->assertRedirect(route('tags.index'));

    $this->assertModelMissing($tag);
});

test('他人のタグは削除できない', function () {
    $user = User::factory()->create();
    $othersTag = Tag::factory()->create();

    $this->actingAs($user)
        ->delete(route('tags.destroy', $othersTag))
        ->assertForbidden();

    $this->assertModelExists($othersTag);
});

test('自分のタグを友達に付けられる', function () {
    $user = User::factory()->create();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $user->id,
        'receiver_id' => $friend->id,
    ]);
    $tag = Tag::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('user_tags.store'), [
            'tag_id' => $tag->id,
            'friend_id' => $friend->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('friends.index'));

    $this->assertDatabaseHas('user_tags', [
        'user_id' => $user->id,
        'friend_id' => $friend->id,
        'tag_id' => $tag->id,
    ]);
});

test('他人のタグは友達に付けられない', function () {
    $user = User::factory()->create();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $user->id,
        'receiver_id' => $friend->id,
    ]);
    $othersTag = Tag::factory()->create();

    $this->actingAs($user)
        ->post(route('user_tags.store'), [
            'tag_id' => $othersTag->id,
            'friend_id' => $friend->id,
        ])
        ->assertSessionHasErrors('tag_id');

    $this->assertDatabaseMissing('user_tags', ['tag_id' => $othersTag->id]);
});

test('友達でない人には自分のタグを付けられない', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    $tag = Tag::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('user_tags.store'), [
            'tag_id' => $tag->id,
            'friend_id' => $stranger->id,
        ])
        ->assertSessionHasErrors('friend_id');

    $this->assertDatabaseMissing('user_tags', ['friend_id' => $stranger->id]);
});

test('申請中の相手には自分のタグを付けられない', function () {
    $user = User::factory()->create();
    $pendingFriend = User::factory()->create();
    Friendship::factory()->pending()->create([
        'requester_id' => $user->id,
        'receiver_id' => $pendingFriend->id,
    ]);
    $tag = Tag::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('user_tags.store'), [
            'tag_id' => $tag->id,
            'friend_id' => $pendingFriend->id,
        ])
        ->assertSessionHasErrors('friend_id');

    $this->assertDatabaseMissing('user_tags', ['friend_id' => $pendingFriend->id]);
});

test('タグを付けた本人はUserTagを削除できる', function () {
    $user = User::factory()->create();
    $userTag = UserTag::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->delete(route('user_tags.destroy', $userTag))
        ->assertRedirect(route('friends.index'));

    $this->assertModelMissing($userTag);
});

test('他人のUserTagは削除できない', function () {
    $user = User::factory()->create();
    $othersUserTag = UserTag::factory()->create();

    $this->actingAs($user)
        ->delete(route('user_tags.destroy', $othersUserTag))
        ->assertForbidden();

    $this->assertModelExists($othersUserTag);
});

test('タグを付けられた側でもUserTagは削除できない', function () {
    $user = User::factory()->create();
    $userTag = UserTag::factory()->create(['friend_id' => $user->id]);

    $this->actingAs($user)
        ->delete(route('user_tags.destroy', $userTag))
        ->assertForbidden();

    $this->assertModelExists($userTag);
});
