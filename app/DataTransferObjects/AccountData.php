<?php

namespace App\DataTransferObjects;

use App\Enums\AccountTypeEnum;

final readonly class AccountData
{
    public function __construct(
        public string $name,
        public AccountTypeEnum $type,
        public float $amount,
        public bool $hidden,
        public int $user_id
    ) {}

    public static function fromValidated(array $data): self
    {
        return new self(
            name: $data['name'],
            type: AccountTypeEnum::from($data['type']),
            amount: (float) $data['amount'],
            hidden: (bool) $data['hidden'],
            user_id: (int) $data['user_id'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type->value,
            'amount' => $this->amount,
            'hidden' => $this->hidden,
            'user_id' => $this->user_id,
        ];
    }
}
