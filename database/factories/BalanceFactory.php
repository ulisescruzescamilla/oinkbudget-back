<?php

namespace Database\Factories;

use App\Enums\BalanceTypeEnum;
use App\Models\Account;
use App\Models\Balance;
use App\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Balance>
 */
class BalanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'description' => fake()->sentence(),
            'amount' => fake()->randomFloat(3, 1, 10000),
            'type' => fake()->randomElement(BalanceTypeEnum::values()),
            'account_name' => fake()->word(),
            'account_id' => Account::factory(),
        ];
    }

    /**
     * Link the balance to the period and date it at a random moment inside the period.
     */
    public function forPeriod(Period $period): static
    {
        return $this->state(fn (array $attributes): array => [
            'period_id' => $period->id,
            'created_at' => fake()->dateTimeBetween(
                $period->start_date->startOfDay(),
                $period->end_date->endOfDay(),
            ),
        ]);
    }
}
