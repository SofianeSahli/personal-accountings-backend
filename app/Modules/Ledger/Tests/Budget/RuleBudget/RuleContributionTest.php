<?php

declare(strict_types=1);

use App\Modules\Ledger\Models\CategoryType;
use App\Modules\Ledger\Models\Frequency;
use App\Modules\Ledger\Models\RecurringRule;
use App\Modules\Ledger\Support\BudgetMonth;
use App\Modules\Ledger\Support\RuleContribution;
use App\Modules\Ledger\Tests\Support\LedgerScenario;

/**
 * @param  array<string, mixed>  $attributes
 */
function contributionRule(array $attributes, string $category = LedgerScenario::SUPERMARKET, CategoryType $type = CategoryType::Expense): RecurringRule
{
    $rule = RecurringRule::factory()->make([
        'amount' => 1_000,
        'frequency' => Frequency::Monthly,
        'interval' => 1,
        'starts_on' => '2026-01-01',
        'ends_on' => null,
        ...$attributes,
    ]);
    $rule->setRelation('category', LedgerScenario::leaf($category, $type));

    return $rule;
}

beforeEach(function (): void {
    LedgerScenario::categories();
});

it('REQ-1.2 counts a weekly rule with four due dates as four amounts', function (): void {
    $rule = contributionRule(['amount' => 650_000, 'frequency' => Frequency::Weekly, 'starts_on' => '2026-11-05']);

    $contribution = RuleContribution::of($rule, BudgetMonth::parse('2026-11'));

    expect($contribution)->not->toBeNull()
        ->and($contribution->amount)->toBe(4 * 650_000)
        ->and($contribution->categoryCode)->toBe(LedgerScenario::SUPERMARKET)
        ->and($contribution->type)->toBe(CategoryType::Expense);
});

it('REQ-1.2 counts a weekly rule with five due dates as five amounts', function (): void {
    $rule = contributionRule(['amount' => 650_000, 'frequency' => Frequency::Weekly, 'starts_on' => '2026-11-02']);

    expect(RuleContribution::of($rule, BudgetMonth::parse('2026-11'))->amount)->toBe(5 * 650_000);
});

it('REQ-1.2 gives null when the rule has no due date in the month', function (): void {
    $rule = contributionRule(['interval' => 2, 'starts_on' => '2026-01-15']);

    expect(RuleContribution::of($rule, BudgetMonth::parse('2026-12')))->toBeNull();
});

it('REQ-1.2 gives null when ends_on is before the month', function (): void {
    $rule = contributionRule(['ends_on' => '2026-10-31']);

    expect(RuleContribution::of($rule, BudgetMonth::parse('2026-11')))->toBeNull();
});

it('REQ-1.2 keeps the amount an integer and the type of the category', function (): void {
    $rule = contributionRule(['amount' => 2_800_000], LedgerScenario::SALARY, CategoryType::Income);

    $contribution = RuleContribution::of($rule, BudgetMonth::parse('2026-11'));

    expect($contribution->amount)->toBeInt()->toBe(2_800_000)
        ->and($contribution->type)->toBe(CategoryType::Income);
});
