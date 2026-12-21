<?php

namespace Database\Factories;

use App\Models\Tag;
use App\Models\User;
use App\Models\UserTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserTag>
 */
class UserTagFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'friend_id' => User::factory(),
            'tag_id' => Tag::factory(),
        ];
    }
}
