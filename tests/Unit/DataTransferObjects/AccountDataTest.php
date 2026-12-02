<?php

use App\DataTransferObjects\AccountData;
use App\Enums\AccountTypeEnum;

it('maps validated data to typed properties and back to an array', function () {
    $data = AccountData::fromValidated([
        'name' => 'Main checking',
        'type' => 'debit_card',
        'amount' => '150.25',
        'hidden' => '0',
        'user_id' => 1,
    ]);

    expect($data->name)->toBe('Main checking')
        ->and($data->type)->toBe(AccountTypeEnum::DEBIT_CARD)
        ->and($data->amount)->toBe(150.25)
        ->and($data->hidden)->toBeFalse()
        ->and($data->user_id)->toBe(1)
        ->and($data->toArray())->toBe([
            'name' => 'Main checking',
            'type' => 'debit_card',
            'amount' => 150.25,
            'hidden' => false,
            'user_id' => 1,
        ]);
});

it('maps every account type to its enum case', function (string $type, AccountTypeEnum $expected) {
    $data = AccountData::fromValidated([
        'name' => 'Main checking',
        'type' => $type,
        'amount' => '150.25',
        'hidden' => '0',
        'user_id' => 1,
    ]);

    expect($data->type)->toBe($expected)
        ->and($data->toArray()['type'])->toBe($type);
})->with([
    'cash' => ['cash', AccountTypeEnum::CASH],
    'debit card' => ['debit_card', AccountTypeEnum::DEBIT_CARD],
    'credit card' => ['credit_card', AccountTypeEnum::CREDIT_CARD],
    'investment' => ['investment', AccountTypeEnum::INVESTMENT],
    'bank' => ['bank', AccountTypeEnum::BANK],
]);

it('maps a provided user_id', function () {
    $data = AccountData::fromValidated([
        'name' => 'Main checking',
        'type' => 'debit_card',
        'amount' => '150.25',
        'hidden' => '0',
        'user_id' => '42',
    ]);

    expect($data->user_id)->toBe(42)
        ->and($data->toArray()['user_id'])->toBe(42);
});
