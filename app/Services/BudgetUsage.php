<?php

namespace App\Services;

use App\Enums\BudgetStatus;
use App\Models\Budget;

final readonly class BudgetUsage
{
    public function __construct(
        public Budget $budget,
        public float $limit,
        public float $used,
        public float $remaining,
        public float $percentage,
        public BudgetStatus $status,
    ) {}

    public static function make(Budget $budget, float $used): self
    {
        $limit = (float) $budget->amount;
        $percentage = $limit > 0 ? $used / $limit * 100 : 0;

        return new self(
            budget: $budget,
            limit: $limit,
            used: round($used, 2),
            remaining: round($limit - $used, 2),
            percentage: round($percentage, 1),
            // Status uses the unrounded value so 99.96% stays "warning", not "exceeded".
            status: BudgetStatus::fromPercentage($percentage),
        );
    }
}
