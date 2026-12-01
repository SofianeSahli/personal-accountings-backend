<?php

declare(strict_types=1);

use App\Modules\Ledger\Models\Category;
use App\Modules\Ledger\Models\CategoryLevel;
use App\Modules\Ledger\Models\CategoryType;
use App\Modules\Ledger\Support\Amounts;
use App\Modules\Ledger\Support\BudgetDraft;
use App\Modules\Ledger\Support\CategoryIndex;
use App\Modules\Ledger\Support\RuleContribution;

const DRAFT_CODES = [
    'home', 'home.housing', 'home.housing.rent', 'home.housing.charges',
    'food', 'food.groceries', 'food.groceries.supermarket',
    'food.eating_out', 'food.eating_out.restaurants',
    'transport', 'transport.fuel', 'transport.fuel.petrol',
    'salary', 'salary.pay', 'salary.pay.monthly',
    'savings', 'savings.account', 'savings.account.deposit',
];

/**
 * @param  list<string>  $retired
 */
function draftIndex(array $retired = []): CategoryIndex
{
    return CategoryIndex::of(array_map(function (string $code) use ($retired): Category {
        $category = new Category([
            'code' => $code,
            'level' => CategoryLevel::from(substr_count($code, '.') + 1),
            'type' => CategoryType::Expense,
            'retired_at' => in_array($code, $retired, true) ? now() : null,
        ]);
        $category->id = 'id:'.$code;

        return $category;
    }, DRAFT_CODES));
}

function contributed(CategoryType $type, string $code, int $amount): RuleContribution
{
    return new RuleContribution($type, $code, $amount);
}

/**
 * @param  array<string, int>  $lines
 * @return array{expectedIncome: ?int, plannedSaving: ?int, lines: array<string, int>}
 */
function planned(?int $income, ?int $saving, array $lines): array
{
    ksort($lines);

    return ['expectedIncome' => $income, 'plannedSaving' => $saving, 'lines' => $lines];
}

it('REQ-1.3 starts a new group line with the amount as planned when no line covers the rule', function (): void {
    $draft = BudgetDraft::empty(draftIndex());

    $draft->add(contributed(CategoryType::Expense, 'home.housing.rent', 650_000));

    expect($draft->plan())->toBe(planned(null, null, ['home.housing' => 650_000]));
});

it('REQ-1.3 adds a second rule of the same group to the same line', function (): void {
    $draft = BudgetDraft::empty(draftIndex());

    $draft->add(contributed(CategoryType::Expense, 'home.housing.rent', 650_000));
    $draft->add(contributed(CategoryType::Expense, 'home.housing.charges', 50_000));

    expect($draft->plan())->toBe(planned(null, null, ['home.housing' => 700_000]));
});

it('REQ-1.3 feeds the top line that covers the rule, with no new line', function (): void {
    $draft = BudgetDraft::stored(draftIndex(), null, null, ['home' => 100]);

    $draft->add(contributed(CategoryType::Expense, 'home.housing.rent', 650_000));

    expect($draft->plan())->toBe(planned(null, null, ['home' => 650_100]));
});

it('REQ-1.3 feeds the group line that covers the rule', function (): void {
    $draft = BudgetDraft::stored(draftIndex(), null, null, ['home.housing' => 100]);

    $draft->add(contributed(CategoryType::Expense, 'home.housing.rent', 650_000));

    expect($draft->plan())->toBe(planned(null, null, ['home.housing' => 650_100]));
});

it('REQ-1.3 adds income to expected income, from null and from a value', function (): void {
    $fromNull = BudgetDraft::empty(draftIndex());
    $fromNull->add(contributed(CategoryType::Income, 'salary.pay.monthly', 2_800_000));

    $fromValue = BudgetDraft::stored(draftIndex(), 500, null, []);
    $fromValue->add(contributed(CategoryType::Income, 'salary.pay.monthly', 2_800_000));

    expect($fromNull->plan())->toBe(planned(2_800_000, null, []))
        ->and($fromValue->plan())->toBe(planned(2_800_500, null, []));
});

it('REQ-1.3 adds saving to planned saving, from null and from a value, never as a line', function (): void {
    $fromNull = BudgetDraft::empty(draftIndex());
    $fromNull->add(contributed(CategoryType::Saving, 'savings.account.deposit', 200_000));

    $fromValue = BudgetDraft::stored(draftIndex(), null, 1_200, []);
    $fromValue->add(contributed(CategoryType::Saving, 'savings.account.deposit', 200_000));

    expect($fromNull->plan())->toBe(planned(null, 200_000, []))
        ->and($fromValue->plan())->toBe(planned(null, 201_200, []));
});

it('REQ-1.4 uses a covering line on a retired category', function (): void {
    $draft = BudgetDraft::stored(draftIndex(['food.groceries']), null, null, ['food.groceries' => 100]);

    $draft->add(contributed(CategoryType::Expense, 'food.groceries.supermarket', 50));

    expect($draft->plan())->toBe(planned(null, null, ['food.groceries' => 150]));
});

it('REQ-1.14 writes nothing for a rule whose new group is retired', function (): void {
    $draft = BudgetDraft::empty(draftIndex(['food.eating_out']));

    $draft->add(contributed(CategoryType::Expense, 'food.eating_out.restaurants', 90_000));

    expect($draft->isEmpty())->toBeTrue()
        ->and($draft->isChanged())->toBeFalse();
});

it('REQ-4.3 caps a line, the income and the saving at the amount maximum', function (): void {
    $draft = BudgetDraft::stored(draftIndex(), Amounts::MAX - 1, Amounts::MAX, ['home.housing' => Amounts::MAX - 100]);

    $draft->add(contributed(CategoryType::Expense, 'home.housing.rent', 650_000));
    $draft->add(contributed(CategoryType::Income, 'salary.pay.monthly', 5));
    $draft->add(contributed(CategoryType::Saving, 'savings.account.deposit', 5));

    expect($draft->plan())->toBe(planned(Amounts::MAX, Amounts::MAX, ['home.housing' => Amounts::MAX]));
});

it('REQ-4.4 gives the same plan whatever the order of three rules', function (): void {
    $rules = [
        contributed(CategoryType::Expense, 'home.housing.rent', 650_000),
        contributed(CategoryType::Expense, 'home.housing.charges', 50_000),
        contributed(CategoryType::Income, 'salary.pay.monthly', 2_800_000),
    ];
    $expected = planned(2_800_000, null, ['home.housing' => 700_000]);

    foreach ([[0, 1, 2], [0, 2, 1], [1, 0, 2], [1, 2, 0], [2, 0, 1], [2, 1, 0]] as $order) {
        $draft = BudgetDraft::empty(draftIndex());

        foreach ($order as $index) {
            $draft->add($rules[$index]);
        }

        expect($draft->plan())->toBe($expected);
    }
});

it('REQ-4.4 agrees with the frontend planFromRules on its cases, from the same rules', function (): void {
    $rentAndCharges = BudgetDraft::fromRules(draftIndex(), [
        contributed(CategoryType::Expense, 'home.housing.rent', 650_000),
        contributed(CategoryType::Expense, 'home.housing.charges', 50_000),
        contributed(CategoryType::Income, 'salary.pay.monthly', 2_800_000),
        contributed(CategoryType::Saving, 'savings.account.deposit', 200_000),
    ]);
    expect($rentAndCharges->plan())->toBe(planned(2_800_000, 200_000, ['home.housing' => 700_000]));

    $coveredByTop = BudgetDraft::stored(draftIndex(), null, null, ['home' => 500]);
    $coveredByTop->add(contributed(CategoryType::Expense, 'home.housing.rent', 100));
    expect($coveredByTop->plan())->toBe(planned(null, null, ['home' => 600]));

    $coveredByGroup = BudgetDraft::stored(draftIndex(), null, null, ['home.housing' => 100]);
    $coveredByGroup->add(contributed(CategoryType::Expense, 'home.housing.rent', 100));
    expect($coveredByGroup->plan())->toBe(planned(null, null, ['home.housing' => 200]));

    $newGroup = BudgetDraft::stored(draftIndex(), null, null, ['transport' => 100]);
    $newGroup->add(contributed(CategoryType::Expense, 'home.housing.rent', 650_000));
    expect($newGroup->plan())->toBe(planned(null, null, ['home.housing' => 650_000, 'transport' => 100]));

    $noRules = BudgetDraft::fromRules(draftIndex(), []);
    expect($noRules->isEmpty())->toBeTrue();
});

it('REQ-1.9 reports only the lines it changed', function (): void {
    $draft = BudgetDraft::stored(draftIndex(), null, null, ['transport.fuel' => 100, 'home.housing' => 5]);

    $draft->add(contributed(CategoryType::Expense, 'home.housing.rent', 10));

    expect(array_map(fn ($line): string => $line->code, $draft->changedLines()))->toBe(['home.housing']);
});
