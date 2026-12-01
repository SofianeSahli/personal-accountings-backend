<?php

declare(strict_types=1);

use App\Modules\Household\Tests\Support\HouseholdScenario;
use App\Modules\Ledger\Models\BudgetPlan;
use App\Modules\Ledger\Models\BudgetPlanLine;
use App\Modules\Ledger\Models\RecurringRule;
use App\Modules\Ledger\Tests\Support\BudgetScenario;
use App\Modules\Ledger\Tests\Support\LedgerScenario;
use App\Modules\Ledger\Tests\Support\RuleBudgetScenario;
use Illuminate\Support\Facades\Artisan;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\patchJson;

/**
 * @return array<string, mixed>
 */
function planSnapshot(object $book): array
{
    return [
        'plans' => BudgetPlan::query()->where('book_id', $book->id)->orderBy('month')->get()
            ->map(fn (BudgetPlan $plan): array => [...$plan->only(['id', 'month', 'expected_income', 'planned_saving', 'updated_by']), 'updated_at' => $plan->updated_at->toIso8601String()])
            ->all(),
        'lines' => BudgetPlanLine::query()->whereIn('budget_plan_id', BudgetPlan::query()->where('book_id', $book->id)->select('id'))
            ->orderBy('id')->get()->map(fn (BudgetPlanLine $line): array => $line->only(['id', 'category_id', 'planned']))->all(),
    ];
}

it('REQ-3.4 leaves every plan unchanged when the hourly job records the due entries', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, ['starts_on' => '2026-10-01']);
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100], 500, 50);
    BudgetScenario::plan($book, '2026-12', ['food.groceries' => 100]);
    $before = planSnapshot($book);

    expect(Artisan::call('ledger:record-due-entries'))->toBe(0);

    expect(planSnapshot($book))->toBe($before);
});

it('REQ-3.4 leaves every plan unchanged when a rule is edited or deleted', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    $rule = RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT, ['starts_on' => '2026-11-01']);
    BudgetScenario::plan($book, '2026-11', ['home.housing' => 650_000, 'food.groceries' => 100], 500, 50);
    BudgetScenario::plan($book, '2026-12', ['food.groceries' => 100]);
    $before = planSnapshot($book);

    patchJson(LedgerScenario::rulesUrl($book, '/'.$rule->id), ['amount' => 700_000, 'ends_on' => '2026-11-20'], HouseholdScenario::as($user))
        ->assertOk();
    expect(planSnapshot($book))->toBe($before);

    deleteJson(LedgerScenario::rulesUrl($book, '/'.$rule->id), [], HouseholdScenario::as($user))
        ->assertNoContent();
    expect(planSnapshot($book))->toBe($before)
        ->and(RecurringRule::query()->count())->toBe(0);
});
