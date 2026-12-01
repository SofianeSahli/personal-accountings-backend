<?php

declare(strict_types=1);

use App\Modules\Identity\Models\User;
use App\Modules\Ledger\Models\BudgetPlan;
use App\Modules\Ledger\Models\Frequency;
use App\Modules\Ledger\Support\BudgetMonth;
use App\Modules\Ledger\Tests\Support\BudgetScenario;
use App\Modules\Ledger\Tests\Support\LedgerScenario;
use App\Modules\Ledger\Tests\Support\RuleBudgetScenario;
use Carbon\CarbonImmutable;

use function Pest\Laravel\travelTo;

it('REQ-1.3 adds the contribution to the group line that covers the rule', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['home.housing' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'home.housing', 'planned' => 650_100]]);
});

it('REQ-1.4 feeds the top line that covers the rule, with no new line', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['home' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'home', 'planned' => 650_100]]);
});

it('REQ-1.3 starts a new group line when no line covers the rule', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toBe([
        ['category' => 'food.groceries', 'planned' => 100],
        ['category' => 'home.housing', 'planned' => 650_000],
    ]);
});

it('REQ-1.3 adds income to expected income and saving to planned saving, from null', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, LedgerScenario::SALARY, ['amount' => 2_800_000]));
    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, LedgerScenario::EMERGENCY_FUND, ['amount' => 200_000]));

    expect(RuleBudgetScenario::headerOf($book, '2026-11'))->toBe([2_800_000, 200_000])
        ->and(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'food.groceries', 'planned' => 100]]);
});

it('REQ-1.3 adds income and saving to stored values', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100], 500, 1_200);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, LedgerScenario::SALARY, ['amount' => 2_800_000]));
    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, LedgerScenario::EMERGENCY_FUND, ['amount' => 200_000]));

    expect(RuleBudgetScenario::headerOf($book, '2026-11'))->toBe([2_800_500, 201_200]);
});

it('REQ-1.2 counts a weekly rule with five due dates in the month as five amounts', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'frequency' => Frequency::Weekly,
        'starts_on' => '2026-11-02',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toContain(['category' => 'home.housing', 'planned' => 3_250_000]);
});

it('REQ-1.2 counts a weekly rule with four due dates in the month as four amounts', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'frequency' => Frequency::Weekly,
        'starts_on' => '2026-11-05',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toContain(['category' => 'home.housing', 'planned' => 2_600_000]);
});

it('REQ-1.2 counts only the weekly dates up to ends_on in the middle of the month', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'frequency' => Frequency::Weekly,
        'starts_on' => '2026-11-02',
        'ends_on' => '2026-11-15',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toContain(['category' => 'home.housing', 'planned' => 1_300_000]);
});

it('REQ-1.2 feeds a rule every 2 months only in the months of its cycle', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);
    BudgetScenario::plan($book, '2026-12', ['food.groceries' => 100]);
    travelTo(CarbonImmutable::parse('2026-11-25 11:00:00', 'UTC'));

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'interval' => 2,
        'starts_on' => '2026-09-15',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toContain(['category' => 'home.housing', 'planned' => 650_000])
        ->and(BudgetScenario::linesOf($book, '2026-12'))->toBe([['category' => 'food.groceries', 'planned' => 100]])
        ->and(BudgetPlan::of($book, BudgetMonth::parse('2026-12'))->first()->updated_at->toIso8601String())
        ->toBe(CarbonImmutable::parse('2026-11-25 10:00:00', 'UTC')->toIso8601String());
});

it('REQ-1.2 feeds a yearly rule only in its month', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);
    BudgetScenario::plan($book, '2026-12', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'frequency' => Frequency::Yearly,
        'starts_on' => '2025-11-10',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toContain(['category' => 'home.housing', 'planned' => 650_000])
        ->and(BudgetScenario::linesOf($book, '2026-12'))->toBe([['category' => 'food.groceries', 'planned' => 100]]);
});

it('REQ-1.2 never overflows a day 31 rule into the next month', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'starts_on' => '2026-01-31',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toContain(['category' => 'home.housing', 'planned' => 650_000]);
});

it('REQ-1.7 feeds a following month later than the start, and not the months before it', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);
    BudgetScenario::plan($book, '2027-01', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'starts_on' => '2027-01-10',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'food.groceries', 'planned' => 100]])
        ->and(BudgetScenario::linesOf($book, '2027-01'))->toContain(['category' => 'home.housing', 'planned' => 650_000]);
});

it('REQ-1.5 creates the current plan from all live rules due in the month, the new rule included', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::CHARGES, ['amount' => 50_000]);
    RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, ['ends_on' => '2026-10-31', 'starts_on' => '2026-01-01']);
    RuleBudgetScenario::rule($user, $book, LedgerScenario::SUPERMARKET, ['amount' => 999])->delete();

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'home.housing', 'planned' => 700_000]])
        ->and(BudgetPlan::query()->where('book_id', $book->id)->sole()->created_by)->toBe($user->id);
});

it('REQ-1.5 fills an empty current row as no plan, without a second row', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetPlan::factory()->inBook($book)->forMonth('2026-11')->create(['expected_income' => null, 'planned_saving' => null]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT));

    expect(RuleBudgetScenario::plansIn($book))->toBe(1)
        ->and(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'home.housing', 'planned' => 650_000]]);
});

it('REQ-1.5 creates no current plan when no live rule is due in the month', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'starts_on' => '2026-12-01',
    ]));

    expect(RuleBudgetScenario::plansIn($book))->toBe(0);
});

it('REQ-1.6 leaves a following month without a plan untouched', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT));

    expect(BudgetScenario::linesOf($book, '2026-12'))->toBe([])
        ->and(RuleBudgetScenario::plansIn($book))->toBe(1);
});

it('REQ-1.6 changes only the contribution of a following month with a plan', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-12', ['food.groceries' => 300], 1_000, 50);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT));

    expect(BudgetScenario::linesOf($book, '2026-12'))->toBe([
        ['category' => 'food.groceries', 'planned' => 300],
        ['category' => 'home.housing', 'planned' => 650_000],
    ])->and(RuleBudgetScenario::headerOf($book, '2026-12'))->toBe([1_000, 50]);
});

it('REQ-1.8 writes no month where the rule has no due date', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-12', ['food.groceries' => 300]);
    travelTo(CarbonImmutable::parse('2026-11-25 11:00:00', 'UTC'));

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'frequency' => Frequency::Monthly,
        'interval' => 2,
        'starts_on' => '2026-11-01',
    ]));

    expect(BudgetPlan::of($book, BudgetMonth::parse('2026-12'))->first()->updated_at->toIso8601String())
        ->toBe(CarbonImmutable::parse('2026-11-25 10:00:00', 'UTC')->toIso8601String());
});

it('REQ-1.7 never writes a past month, nor the month 13 ahead', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-10', ['food.groceries' => 100]);
    BudgetScenario::plan($book, '2027-12', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'starts_on' => '2026-10-01',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-10'))->toBe([['category' => 'food.groceries', 'planned' => 100]])
        ->and(BudgetScenario::linesOf($book, '2027-12'))->toBe([['category' => 'food.groceries', 'planned' => 100]]);
});

it('REQ-1.7 uses the book timezone for the first of the month', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    travelTo(CarbonImmutable::parse('2026-10-31 23:30:00', 'UTC'));

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, [
        'starts_on' => '2026-11-01',
    ]));

    expect(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'home.housing', 'planned' => 650_000]])
        ->and(BudgetScenario::linesOf($book, '2026-10'))->toBe([]);
});

it('REQ-3.2 never touches the plan of another book', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    $other = LedgerScenario::personalBook(User::factory()->create());
    BudgetScenario::plan($other, '2026-11', ['food.groceries' => 100]);

    RuleBudgetScenario::add($user, $book, RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT));

    expect(BudgetScenario::linesOf($other, '2026-11'))->toBe([['category' => 'food.groceries', 'planned' => 100]]);
});

it('REQ-1.10 sets updated_by to the creator and keeps created_by of an existing plan', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    $author = User::factory()->create();
    $plan = BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);
    $plan->forceFill(['created_by' => $user->id, 'updated_by' => $user->id])->save();

    RuleBudgetScenario::add($author, $book, RuleBudgetScenario::rule($author, $book, RuleBudgetScenario::RENT));

    $plan->refresh();
    expect($plan->created_by)->toBe($user->id)
        ->and($plan->updated_by)->toBe($author->id);
});

it('REQ-1.10 sets created_by and updated_by to the creator of a new current plan', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    $author = User::factory()->create();

    RuleBudgetScenario::add($author, $book, RuleBudgetScenario::rule($author, $book, RuleBudgetScenario::RENT));

    $plan = BudgetPlan::query()->sole();
    expect($plan->created_by)->toBe($author->id)
        ->and($plan->updated_by)->toBe($author->id);
});
