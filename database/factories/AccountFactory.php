<?php

namespace Database\Factories;

use App\Enums\AccountTypeEnum;
use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'type' => fake()->randomElement(AccountTypeEnum::values()),
            'amount' => fake()->randomFloat(2, 0, 10000),
            'hidden' => false,
            'user_id' => User::factory(),
        ];
    }
}
