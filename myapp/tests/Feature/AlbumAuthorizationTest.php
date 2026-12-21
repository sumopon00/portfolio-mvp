<?php

use App\Models\Album;
use App\Models\Friendship;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * 持ち主とメンバーが友達で、メンバーが参加しているアルバムを作る
 *
 * @return array{0: User, 1: User, 2: Album}
 */
function createAlbumWithMember(bool $showAllPostsToMembers = false): array
{
    $owner = User::factory()->create();
    $member = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $owner->id,
        'receiver_id' => $member->id,
    ]);

    $album = Album::factory()->create([
        'user_id' => $owner->id,
        'show_all_posts_to_members' => $showAllPostsToMembers,
    ]);
    $album->members()->attach($member);

    return [$owner, $member, $album];
}

// A. アルバム自体の権限

test('持ち主はアルバムを見られる', function () {
    [$owner, , $album] = createAlbumWithMember();

    $this->actingAs($owner)
        ->get(route('albums.show', $album))
        ->assertOk();
});

test('メンバーはアルバムを見られる', function () {
    [, $member, $album] = createAlbumWithMember();

    $this->actingAs($member)
        ->get(route('albums.show', $album))
        ->assertOk();
});

test('持ち主の友達でもメンバーでなければアルバムを見られない', function () {
    [$owner, , $album] = createAlbumWithMember();
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $owner->id,
        'receiver_id' => $friend->id,
    ]);

    $this->actingAs($friend)
        ->get(route('albums.show', $album))
        ->assertForbidden();
});

test('持ち主はアルバムを削除できる', function () {
    [$owner, , $album] = createAlbumWithMember();

    $this->actingAs($owner)
        ->delete(route('albums.destroy', $album))
        ->assertRedirect(route('albums.index'));

    $this->assertModelMissing($album);
});

test('メンバーはアルバムを削除できない', function () {
    [, $member, $album] = createAlbumWithMember();

    $this->actingAs($member)
        ->delete(route('albums.destroy', $album))
        ->assertForbidden();

    $this->assertModelExists($album);
});

// B. メンバーへの表示範囲設定

test('タグに従う設定のアルバムでは、タグのないメンバーはタグ限定の投稿を見られない', function () {
    [$owner, $member, $album] = createAlbumWithMember(showAllPostsToMembers: false);
    $post = Post::factory()->create(['user_id' => $owner->id, 'visibility' => 'tags']);
    $album->posts()->attach($post);

    $this->actingAs($member)
        ->get(route('posts.show', $post))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('albums.show', $album))
        ->assertViewHas('posts', fn ($posts) => ! $posts->contains($post));
});

test('メンバー全員に表示する設定のアルバムでは、タグがなくても投稿を見られる', function () {
    [$owner, $member, $album] = createAlbumWithMember(showAllPostsToMembers: true);
    $post = Post::factory()->create(['user_id' => $owner->id, 'visibility' => 'tags']);
    $album->posts()->attach($post);

    $this->actingAs($member)
        ->get(route('posts.show', $post))
        ->assertOk();

    $this->actingAs($member)
        ->get(route('albums.show', $album))
        ->assertViewHas('posts', fn ($posts) => $posts->contains($post));
});

test('メンバー全員に表示する設定でも、アルバムの部外者は投稿を見られない', function () {
    [$owner, , $album] = createAlbumWithMember(showAllPostsToMembers: true);
    $friend = User::factory()->create();
    Friendship::factory()->create([
        'requester_id' => $owner->id,
        'receiver_id' => $friend->id,
    ]);
    $post = Post::factory()->create(['user_id' => $owner->id, 'visibility' => 'tags']);
    $album->posts()->attach($post);

    $this->actingAs($friend)
        ->get(route('posts.show', $post))
        ->assertForbidden();
});

test('共有でないアルバムでは、設定がオンでもメンバーはタグ限定の投稿を見られない', function () {
    [$owner, $member, $album] = createAlbumWithMember(showAllPostsToMembers: true);
    $album->update(['is_shared' => false]);
    $post = Post::factory()->create(['user_id' => $owner->id, 'visibility' => 'tags']);
    $album->posts()->attach($post);

    $this->actingAs($member)
        ->get(route('posts.show', $post))
        ->assertForbidden();
});

// C. 投稿時の album_id の検証

test('参加しているアルバムには投稿を追加できる', function () {
    Storage::fake('public');
    [, $member, $album] = createAlbumWithMember();

    $this->actingAs($member)
        ->post(route('posts.store'), [
            'image' => UploadedFile::fake()->image('photo.jpg'),
            'visibility' => 'all',
            'album_id' => $album->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('posts.index'));

    expect($album->posts()->count())->toBe(1);
});

test('無関係な人のアルバムには投稿を追加できない', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $othersAlbum = Album::factory()->create();

    $this->actingAs($user)
        ->post(route('posts.store'), [
            'image' => UploadedFile::fake()->image('photo.jpg'),
            'visibility' => 'all',
            'album_id' => $othersAlbum->id,
        ])
        ->assertSessionHasErrors('album_id');

    expect($othersAlbum->posts()->count())->toBe(0);
    $this->assertDatabaseMissing('posts', ['user_id' => $user->id]);
});
