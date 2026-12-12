<?php

use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Incomes\Pages\CreateIncome;
use App\Filament\Resources\Periods\Pages\CreatePeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'web');
});

test('every dashboard date picker uses the format from config/app.php', function (string $page, string $field, string $configKey) {
    $picker = Livewire::test($page)->instance()->getSchema('form')->getComponent($field);

    expect($picker->getDisplayFormat())->toBe(config($configKey));
})->with([
    'expense date' => [CreateExpense::class, 'created_at', 'app.datetime_format'],
    'income date' => [CreateIncome::class, 'created_at', 'app.datetime_format'],
    'period start' => [CreatePeriod::class, 'start_date', 'app.date_format'],
    'period end' => [CreatePeriod::class, 'end_date', 'app.date_format'],
]);

test('every dashboard date picker uses the custom picker instead of the native one', function (string $page, string $field) {
    $picker = Livewire::test($page)->instance()->getSchema('form')->getComponent($field);

    expect($picker->isNative())->toBeFalse();
})->with([
    'expense date' => [CreateExpense::class, 'created_at'],
    'income date' => [CreateIncome::class, 'created_at'],
    'period start' => [CreatePeriod::class, 'start_date'],
    'period end' => [CreatePeriod::class, 'end_date'],
]);
