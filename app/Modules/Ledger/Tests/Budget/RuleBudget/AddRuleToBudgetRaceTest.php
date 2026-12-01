<?php

declare(strict_types=1);

use App\Modules\Ledger\Models\BudgetPlan;
use App\Modules\Ledger\Tests\Support\BudgetScenario;
use App\Modules\Ledger\Tests\Support\RuleBudgetScenario;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

it('REQ-4.2 re-reads a current plan inserted by another writer, and adds only the new contribution', function (): void {
    [$user, $book] = RuleBudgetScenario::start();
    $rule = RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT);
    $inserted = false;

    DB::listen(function (QueryExecuted $query) use (&$inserted, $book): void {
        if ($inserted || ! str_contains($query->sql, 'for update') || ! str_contains($query->sql, '`budget_plans`')) {
            return;
        }

        $inserted = true;
        BudgetScenario::plan($book, '2026-11', ['food.groceries' => 100], 500, null);
    });

    RuleBudgetScenario::add($user, $book, $rule);

    expect($inserted)->toBeTrue()
        ->and(BudgetScenario::linesOf($book, '2026-11'))->toBe([
            ['category' => 'food.groceries', 'planned' => 100],
            ['category' => 'home.housing', 'planned' => 650_000],
        ])
        ->and(RuleBudgetScenario::headerOf($book, '2026-11'))->toBe([500, null])
        ->and(BudgetPlan::query()->where('book_id', $book->id)->count())->toBe(1);
});
