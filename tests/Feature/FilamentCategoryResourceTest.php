<?php

use App\Enums\BalanceTypeEnum;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Budget;
use App\Models\Category;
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

    $this->get('/dashboard/categories')->assertRedirect('/dashboard/login');
});

test('list shows only the categories of the user', function () {
    $mine = Category::factory()->count(2)->create(['user_id' => $this->user->id]);
    $foreign = Category::factory()->create();

    Livewire::test(ListCategories::class)
        ->assertCanSeeTableRecords($mine)
        ->assertCanNotSeeTableRecords([$foreign]);
});

test('create stores the category for the user with a trimmed name', function () {
    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => '  Comida  ', 'type' => 'expense', 'color' => '#112233', 'icon_code' => 'food'])
        ->call('create')
        ->assertHasNoFormErrors();

    $category = Category::query()->firstOrFail();

    expect($category->name)->toBe('Comida')
        ->and($category->user_id)->toBe($this->user->id)
        ->and($category->type)->toBe(BalanceTypeEnum::EXPENSE)
        ->and($category->icon_code)->toBe('food');
});

test('create applies default color and icon', function () {
    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Salario', 'type' => 'income'])
        ->call('create')
        ->assertHasNoFormErrors();

    $category = Category::query()->firstOrFail();

    expect($category->color)->toBe('#8C6DE2')->and($category->icon_code)->toBe('tag');
});

test('create validates required fields and formats', function () {
    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => null, 'type' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'type' => 'required']);

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'X', 'type' => 'expense', 'icon_code' => 'abcdefghijk'])
        ->call('create')
        ->assertHasFormErrors(['icon_code']);
});

test('create rejects duplicate names case-insensitively for the same user', function () {
    Category::factory()->create(['user_id' => $this->user->id, 'name' => 'Comida']);

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => ' comida ', 'type' => 'expense'])
        ->call('create')
        ->assertHasFormErrors(['name']);

    expect(Category::query()->count())->toBe(1);
});

test('create allows a name used by another user or a soft deleted category', function () {
    Category::factory()->create(['name' => 'Comida']);
    Category::factory()->create(['user_id' => $this->user->id, 'name' => 'Cine'])->delete();

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Comida', 'type' => 'expense'])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Cine', 'type' => 'expense'])
        ->call('create')
        ->assertHasNoFormErrors();
});

test('edit keeps own name, allows case change and updates fields', function () {
    $category = Category::factory()->create(['user_id' => $this->user->id, 'name' => 'Comida', 'type' => 'expense']);

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->fillForm(['name' => 'COMIDA', 'type' => 'income'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($category->fresh())->name->toBe('COMIDA')->type->toBe(BalanceTypeEnum::INCOME);
});

test('edit rejects a name used by another category', function () {
    Category::factory()->create(['user_id' => $this->user->id, 'name' => 'Comida']);
    $category = Category::factory()->create(['user_id' => $this->user->id, 'name' => 'Cine']);

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->fillForm(['name' => 'comida'])
        ->call('save')
        ->assertHasFormErrors(['name']);
});

test('user cannot edit categories of other users', function () {
    $foreign = Category::factory()->create();

    Livewire::test(EditCategory::class, ['record' => $foreign->getKey()])->assertNotFound();
});

test('delete permanently removes a category without budgets', function () {
    $category = Category::factory()->create(['user_id' => $this->user->id]);

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->callAction(DeleteAction::class);

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);
});

test('delete soft deletes a category with budgets and keeps the budget category', function () {
    $category = Category::factory()->create(['user_id' => $this->user->id]);
    $budget = Budget::factory()->create([
        'user_id' => $this->user->id,
        'category_id' => $category->id,
        'period_id' => Period::factory()->active()->create()->id,
    ]);

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->callAction(DeleteAction::class);

    expect(Category::withTrashed()->find($category->id)->trashed())->toBeTrue()
        ->and($budget->fresh()->category_id)->toBe($category->id);
});
