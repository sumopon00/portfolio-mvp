<?php

use App\Models\Friendship;
use App\Models\User;

test('申請された人は保留中の友達申請を承認できる', function () {
    $requester = User::factory()->create();
    $receiver = User::factory()->create();
    $friendship = Friendship::factory()->pending()->create([
        'requester_id' => $requester->id,
        'receiver_id' => $receiver->id,
    ]);

    $this->actingAs($receiver)
        ->patch(route('friends.accept', $friendship))
        ->assertRedirect(route('friends.index'));

    expect($friendship->fresh()->status)->toBe('accepted');
});

test('申請された人は保留中の友達申請を拒否できる', function () {
    $requester = User::factory()->create();
    $receiver = User::factory()->create();
    $friendship = Friendship::factory()->pending()->create([
        'requester_id' => $requester->id,
        'receiver_id' => $receiver->id,
    ]);

    $this->actingAs($receiver)
        ->patch(route('friends.reject', $friendship))
        ->assertRedirect(route('friends.index'));

    expect($friendship->fresh()->status)->toBe('rejected');
});

test('申請した本人は自分の友達申請を承認できない', function () {
    $requester = User::factory()->create();
    $receiver = User::factory()->create();
    $friendship = Friendship::factory()->pending()->create([
        'requester_id' => $requester->id,
        'receiver_id' => $receiver->id,
    ]);

    $this->actingAs($requester)
        ->patch(route('friends.accept', $friendship))
        ->assertForbidden();

    expect($friendship->fresh()->status)->toBe('pending');
});

test('無関係な人は他人の友達申請を承認できない', function () {
    $requester = User::factory()->create();
    $receiver = User::factory()->create();
    $stranger = User::factory()->create();
    $friendship = Friendship::factory()->pending()->create([
        'requester_id' => $requester->id,
        'receiver_id' => $receiver->id,
    ]);

    $this->actingAs($stranger)
        ->patch(route('friends.accept', $friendship))
        ->assertForbidden();

    expect($friendship->fresh()->status)->toBe('pending');
});

test('拒否済みの友達申請は後から承認できない', function () {
    $requester = User::factory()->create();
    $receiver = User::factory()->create();
    $friendship = Friendship::factory()->create([
        'requester_id' => $requester->id,
        'receiver_id' => $receiver->id,
        'status' => 'rejected',
    ]);

    $this->actingAs($receiver)
        ->patch(route('friends.accept', $friendship))
        ->assertForbidden();

    expect($friendship->fresh()->status)->toBe('rejected');
});

test('友達関係の当事者は友達を解除できる', function () {
    $requester = User::factory()->create();
    $receiver = User::factory()->create();
    $friendship = Friendship::factory()->create([
        'requester_id' => $requester->id,
        'receiver_id' => $receiver->id,
    ]);

    $this->actingAs($receiver)
        ->delete(route('friends.destroy', $friendship))
        ->assertRedirect(route('friends.index'));

    $this->assertModelMissing($friendship);
});

test('無関係な人は他人同士の友達関係を削除できない', function () {
    $requester = User::factory()->create();
    $receiver = User::factory()->create();
    $stranger = User::factory()->create();
    $friendship = Friendship::factory()->create([
        'requester_id' => $requester->id,
        'receiver_id' => $receiver->id,
    ]);

    $this->actingAs($stranger)
        ->delete(route('friends.destroy', $friendship))
        ->assertForbidden();

    $this->assertModelExists($friendship);
});
