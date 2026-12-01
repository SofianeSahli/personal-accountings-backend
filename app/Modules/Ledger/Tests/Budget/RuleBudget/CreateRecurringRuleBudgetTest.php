<?php

declare(strict_types=1);

use App\Modules\Household\Tests\Support\HouseholdScenario;
use App\Modules\Identity\Models\User;
use App\Modules\Ledger\Actions\CreateRecurringRule;
use App\Modules\Ledger\Models\Book;
use App\Modules\Ledger\Models\BudgetPlan;
use App\Modules\Ledger\Models\RecurringRule;
use App\Modules\Ledger\Models\Transaction;
use App\Modules\Ledger\Support\Amounts;
use App\Modules\Ledger\Tests\Support\BudgetScenario;
use App\Modules\Ledger\Tests\Support\LedgerScenario;
use App\Modules\Ledger\Tests\Support\RuleBudgetScenario;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\postJson;

/**
 * @param  array<string, mixed>  $overrides
 * @return TestResponse<Response>
 */
function createRentRule(User $user, Book $book, array $overrides = []): TestResponse
{
    return postJson(
        LedgerScenario::rulesUrl($book),
        LedgerScenario::rule(['category' => RuleBudgetScenario::RENT, 'amount' => 650_000, 'starts_on' => '2026-11-01', ...$overrides]),
        HouseholdScenario::as($user),
    );
}

it('REQ-1.1 adds the rule to the current month and to a following month with a plan, and answers as before', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);
    BudgetScenario::plan($book, '2026-12', ['food.groceries' => 100]);

    createRentRule($user, $book, ['starts_on' => '2026-11-01'])
        ->assertCreated()
        ->assertJsonPath('data.category', RuleBudgetScenario::RENT)
        ->assertJsonPath('data.amount', 650_000)
        ->assertJsonPath('data.next_date', '2026-12-01');

    expect(BudgetScenario::linesOf($book, '2026-11'))->toBe([
        ['category' => 'food.groceries', 'planned' => 100],
        ['category' => 'home.housing', 'planned' => 650_000],
    ])->and(BudgetScenario::linesOf($book, '2026-12'))->toBe([
        ['category' => 'food.groceries', 'planned' => 100],
        ['category' => 'home.housing', 'planned' => 650_000],
    ]);
});

it('REQ-1.12 rolls back the rule, its entries and the budget when the budget step fails', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);
    $failed = false;

    DB::listen(function (QueryExecuted $query) use (&$failed): void {
        if (! $failed && str_starts_with($query->sql, 'update `budget_plans`')) {
            $failed = true;
            throw new RuntimeException('The budget step failed.');
        }
    });

    createRentRule($user, $book, ['starts_on' => '2026-10-01'])->assertStatus(500);

    expect($failed)->toBeTrue()
        ->and(RecurringRule::query()->count())->toBe(0)
        ->and(Transaction::query()->count())->toBe(0)
        ->and(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'food.groceries', 'planned' => 100]]);
});

it('REQ-1.11 stores the amount maximum on a line whose sum would exceed it, and creates the rule', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    BudgetScenario::plan($book, '2026-11', ['home.housing' => Amounts::MAX - 100]);

    createRentRule($user, $book)->assertCreated();

    expect(RecurringRule::query()->count())->toBe(1)
        ->and(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'home.housing', 'planned' => Amounts::MAX]]);
});

it('REQ-1.13 answers the limit before any budget write', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    for ($index = 0; $index < CreateRecurringRule::RULES_PER_BOOK; $index++) {
        RecurringRule::factory()->inBook($book)->create();
    }
    BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100]);

    createRentRule($user, $book)
        ->assertStatus(422)
        ->assertExactJson(['error' => ['code' => 'recurring_rule.limit_reached']]);

    expect(BudgetScenario::linesOf($book, '2026-11'))->toBe([['category' => 'food.groceries', 'planned' => 100]])
        ->and(BudgetPlan::query()->where('book_id', $book->id)->count())->toBe(1);
});
