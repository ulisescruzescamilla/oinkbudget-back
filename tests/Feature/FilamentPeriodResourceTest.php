<?php

use App\Filament\Resources\Periods\Pages\CreatePeriod;
use App\Filament\Resources\Periods\Pages\EditPeriod;
use App\Filament\Resources\Periods\Pages\ListPeriods;
use App\Models\Budget;
use App\Models\Period;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'web');
});

test('guests are redirected to login', function () {
    auth()->forgetGuards();

    $this->get('/dashboard/periods')->assertRedirect('/dashboard/login');
});

test('periods are listed', function () {
    $periods = Period::factory()->count(3)->create();

    Livewire::test(ListPeriods::class)->assertCanSeeTableRecords($periods);
});

test('a period can be created', function () {
    Livewire::test(CreatePeriod::class)
        ->fillForm(['start_date' => '2026-12-01 00:00:00', 'end_date' => '2026-12-31 00:00:00', 'is_active' => false])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('periods', ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
});

test('creating an active period deactivates the previous one', function () {
    $previous = Period::factory()->active()->create();

    Livewire::test(CreatePeriod::class)
        ->fillForm(['start_date' => '2027-01-01 00:00:00', 'end_date' => '2027-01-31 00:00:00', 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    expect($previous->fresh()->is_active)->toBeFalse()
        ->and(Period::where('is_active', true)->count())->toBe(1);
});

test('period validation fails with bad data', function () {
    Livewire::test(CreatePeriod::class)
        ->fillForm(['start_date' => '2026-12-10 00:00:00', 'end_date' => '2026-12-01 00:00:00'])
        ->call('create')
        ->assertHasFormErrors(['end_date']);

    Livewire::test(CreatePeriod::class)
        ->fillForm(['start_date' => null, 'end_date' => null])
        ->call('create')
        ->assertHasFormErrors(['start_date' => 'required', 'end_date' => 'required']);
});

test('a period can be edited', function () {
    $period = Period::factory()->create();

    Livewire::test(EditPeriod::class, ['record' => $period->getKey()])
        ->fillForm(['start_date' => '2026-05-01 00:00:00', 'end_date' => '2026-05-31 00:00:00'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($period->fresh()->start_date->toDateString())->toBe('2026-05-01');
});

test('deleting a period nulls its budgets period', function () {
    $period = Period::factory()->create();
    $budget = Budget::factory()->create(['user_id' => $this->user->id, 'period_id' => $period->id]);

    Livewire::test(EditPeriod::class, ['record' => $period->getKey()])
        ->callAction(DeleteAction::class);

    $this->assertDatabaseMissing('periods', ['id' => $period->id]);
    expect($budget->fresh()->period_id)->toBeNull();
});

test('date inputs and columns use the configured display format', function () {
    config(['app.date_format' => 'd/m/Y']);
    $period = Period::factory()->create(['start_date' => '2026-03-05', 'end_date' => '2026-03-31']);

    Livewire::test(ListPeriods::class)->assertSee('05/03/2026');

    $component = Livewire::test(EditPeriod::class, ['record' => $period->getKey()]);
    expect($component->instance()->getSchema('form')->getComponent('start_date')->getDisplayFormat())->toBe('d/m/Y');
});
