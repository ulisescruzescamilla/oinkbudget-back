<?php

namespace App\DataTransferObjects;

use App\Enums\BalanceTypeEnum;
use Carbon\Carbon;

final readonly class BalanceData
{
    public function __construct(
        public string $description,
        public float $amount,
        public BalanceTypeEnum $type,
        public string $account_name,
        public int $account_id,
        public ?string $balanceable_type = null,
        public ?int $balanceable_id = null,
        public ?string $created_at = null,
        public ?int $period_id = null,
    ) {}

    public static function fromValidated(array $data): self
    {
        return new self(
            description: $data['description'],
            amount: (float) $data['amount'],
            type: BalanceTypeEnum::from($data['type']),
            account_name: $data['account_name'],
            account_id: (int) $data['account_id'],
            balanceable_type: $data['balanceable_type'] ?? null,
            balanceable_id: isset($data['balanceable_id']) ? (int) $data['balanceable_id'] : null,
            created_at: $data['created_at'] ?? null,
            period_id: isset($data['period_id']) ? (int) $data['period_id'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'description' => $this->description,
            'amount' => $this->amount,
            'type' => $this->type->value,
            'account_name' => $this->account_name,
            'account_id' => $this->account_id,
            'balanceable_type' => $this->balanceable_type,
            'balanceable_id' => $this->balanceable_id,
        ];

        if ($this->created_at !== null) {
            $data['created_at'] = Carbon::parse($this->created_at)->utc();
        }

        if ($this->period_id !== null) {
            $data['period_id'] = $this->period_id;
        }

        return $data;
    }
}
