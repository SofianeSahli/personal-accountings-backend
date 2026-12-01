<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Support;

use App\Modules\Ledger\Models\CategoryType;
use App\Modules\Ledger\Models\RecurringRule;

final readonly class RuleContribution
{
    public function __construct(
        public CategoryType $type,
        public string $categoryCode,
        public int $amount,
    ) {}

    public static function of(RecurringRule $rule, BudgetMonth $month): ?self
    {
        $count = count($rule->schedule()->datesIn($month));

        if ($count === 0) {
            return null;
        }

        return new self($rule->category->type, $rule->category->code, $rule->amount * $count);
    }
}
