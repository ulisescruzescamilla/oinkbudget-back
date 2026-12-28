<?php

namespace Database\Seeders;

use App\DataTransferObjects\ExpenseData;
use App\DataTransferObjects\IncomeData;
use App\Enums\AccountTypeEnum;
use App\Enums\BalanceTypeEnum;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Period;
use App\Models\User;
use App\Repositories\ExpenseRepository;
use App\Repositories\IncomeRepository;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dummy data for local development: php artisan db:seed --class=localDev
 */
class localDev extends Seeder
{
    private const USER_EMAIL = 'admin@example.com';

    public function __construct(
        private readonly ExpenseRepository $expenseRepository,
        private readonly IncomeRepository $incomeRepository,
    ) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('The localDev seeder cannot run in production.');

            return;
        }

        if (User::query()->where('email', self::USER_EMAIL)->exists()) {
            $this->command?->warn('Dummy data is already there. Run "migrate:fresh" first to seed it again.');

            return;
        }

        DB::transaction(function (): void {
            $this->call([
                AuthSeeder::class,
                CategorySeeder::class,
            ]);

            $user = User::query()->where('email', self::USER_EMAIL)->firstOrFail();

            Category::query()->whereNull('user_id')->update(['user_id' => $user->id]);

            $accounts = $this->createAccounts($user);

            foreach ($this->halfMonthRanges() as [$start, $end]) {
                $this->seedPeriod($user, $accounts, $start, $end, isActive: now()->between($start, $end->endOfDay()));
            }
        });
    }

    /**
     * @return Collection<string, Account>
     */
    private function createAccounts(User $user): Collection
    {
        return collect([
            ['name' => 'Efectivo', 'type' => AccountTypeEnum::CASH, 'amount' => 3000],
            ['name' => 'Débito', 'type' => AccountTypeEnum::DEBIT_CARD, 'amount' => 15000],
            ['name' => 'Crédito', 'type' => AccountTypeEnum::CREDIT_CARD, 'amount' => 10000],
            ['name' => 'Banco', 'type' => AccountTypeEnum::BANK, 'amount' => 25000],
            ['name' => 'Inversión', 'type' => AccountTypeEnum::INVESTMENT, 'amount' => 50000],
        ])->mapWithKeys(fn (array $account): array => [
            $account['name'] => Account::query()->create([
                ...$account,
                'type' => $account['type']->value,
                'hidden' => false,
                'user_id' => $user->id,
            ]),
        ]);
    }

    /**
     * The 1st-15th and 16th-end of month ranges of last month and this month,
     * leaving out any range that has not started yet.
     *
     * @return array<int, array{0: CarbonInterface, 1: CarbonInterface}>
     */
    private function halfMonthRanges(): array
    {
        return collect([now()->subMonthNoOverflow()->startOfMonth(), now()->startOfMonth()])
            ->flatMap(fn (CarbonInterface $month): array => [
                [$month, $month->day(15)],
                [$month->day(16), $month->endOfMonth()->startOfDay()],
            ])
            ->filter(fn (array $range): bool => $range[0]->lte(now()))
            ->values()
            ->all();
    }

    /**
     * Create a half-month period with its budgets, incomes and expenses.
     *
     * @param  Collection<string, Account>  $accounts
     */
    private function seedPeriod(User $user, Collection $accounts, CarbonInterface $start, CarbonInterface $end, bool $isActive): void
    {
        if ($isActive) {
            Period::query()->update(['is_active' => false]);
        }

        $period = Period::query()->updateOrCreate(
            [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            ['is_active' => $isActive],
        );

        $lastMoment = $isActive ? now() : $end->endOfDay();

        $incomeCategory = Category::query()->firstOrCreate(
            ['name' => 'Salario', 'type' => BalanceTypeEnum::INCOME->value, 'user_id' => $user->id],
            ['color' => '#00A35C', 'icon_code' => 'cash'],
        );

        foreach (['Nómina quincenal', 'Trabajo freelance'] as $index => $description) {
            $this->incomeRepository->store(new IncomeData(
                amount: $index === 0 ? 18000 : 4500,
                description: $description,
                account_id: $accounts['Banco']->id,
                created_at: $this->randomMoment($start, $lastMoment),
                category_id: $incomeCategory->id,
            ));
        }

        $limits = [
            'Mercado' => 6000,
            'Restaurantes' => 3000,
            'Transporte' => 2000,
            'Ocio' => 1500,
            'Salud' => 1200,
            'Servicios' => 3500,
            'Ahorro' => 4000,
            'Otro' => 1000,
        ];
        $categories = Category::query()->where('user_id', $user->id)->get()->keyBy('name');
        $spendingAccounts = $accounts->only(['Efectivo', 'Débito', 'Crédito'])->values();

        foreach ($limits as $name => $limit) {
            $budget = Budget::query()->create([
                'name' => $name,
                'max_limit' => $limit,
                'expense_amount' => 0,
                'percentage_value' => (int) round($limit / array_sum($limits) * 100),
                'category_id' => $categories[$name]->id,
                'period_id' => $period->id,
                'user_id' => $user->id,
            ]);

            foreach (range(1, 4) as $number) {
                $this->expenseRepository->store(new ExpenseData(
                    amount: round($limit * random_int(5, 22) / 100, 2),
                    description: "{$name} #{$number}",
                    budget_id: $budget->id,
                    account_id: $spendingAccounts->random()->id,
                    created_at: $isActive && $number === 1 && in_array($name, ['Mercado', 'Transporte'], true)
                        ? now()->toDateTimeString()
                        : $this->randomMoment($start, $lastMoment),
                    category_id: $budget->category_id,
                ));
            }
        }
    }

    private function randomMoment(CarbonInterface $from, CarbonInterface $to): string
    {
        return $from->addSeconds(random_int(0, (int) $from->diffInSeconds($to)))->toDateTimeString();
    }
}
