<?php

declare(strict_types=1);

use App\Modules\Identity\Models\User;
use App\Modules\Ledger\Models\Book;
use App\Modules\Ledger\Support\BudgetMonth;
use App\Modules\Ledger\Tests\Support\BudgetScenario;
use App\Modules\Ledger\Tests\Support\LedgerScenario;
use App\Modules\Ledger\Tests\Support\RuleBudgetScenario;
use Illuminate\Support\Facades\DB;

const WINDOW_MONTHS = 13;

/**
 * @return array{reads: int, writes: int}
 */
function queriesOf(Closure $action): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $action();
    $log = DB::getQueryLog();
    DB::disableQueryLog();

    $reads = 0;
    $writes = 0;

    foreach ($log as $query) {
        $sql = strtolower(ltrim($query['query']));

        if (str_starts_with($sql, 'select')) {
            $reads++;
        } elseif (preg_match('/^(insert|update|delete)\b/', $sql) === 1) {
            $writes++;
        }
    }

    return ['reads' => $reads, 'writes' => $writes];
}

/**
 * @return array{reads: int, writes: int}
 */
function queriesToAddRule(Book $book, User $user): array
{
    $rule = RuleBudgetScenario::rule($user, $book, RuleBudgetScenario::RENT);

    return queriesOf(fn () => RuleBudgetScenario::add($user, $book, $rule));
}

beforeEach(function (): void {
    RuleBudgetScenario::setUp();
});

it('REQ-4.1 reads the same number of times for one plan and for thirteen plans', function (): void {
    $user = User::factory()->create();
    $single = LedgerScenario::personalBook($user);
    BudgetScenario::plan($single, '2026-11', ['food.groceries' => 100]);

    $full = LedgerScenario::personalBook(User::factory()->create());
    $first = BudgetMonth::parse('2026-11');
    for ($ahead = 0; $ahead < WINDOW_MONTHS; $ahead++) {
        BudgetScenario::plan($full, $first->plusMonths($ahead)->key, ['food.groceries' => 100]);
    }

    $oneReads = queriesToAddRule($single, $user);
    $fullReads = queriesToAddRule($full, $user);

    expect($fullReads['reads'])->toBe($oneReads['reads'])
        ->and($fullReads['reads'])->toBeLessThanOrEqual(5);
});

it('REQ-4.1 writes at most three statements per month it changes', function (): void {
    $user = User::factory()->create();
    $book = LedgerScenario::personalBook($user);
    $first = BudgetMonth::parse('2026-11');
    for ($ahead = 0; $ahead < WINDOW_MONTHS; $ahead++) {
        BudgetScenario::plan($book, $first->plusMonths($ahead)->key, ['food.groceries' => 100]);
    }

    $writes = queriesToAddRule($book, $user)['writes'];

    expect($writes)->toBeLessThanOrEqual(3 * WINDOW_MONTHS)
        ->and($writes)->toBe(2 * WINDOW_MONTHS);
});
