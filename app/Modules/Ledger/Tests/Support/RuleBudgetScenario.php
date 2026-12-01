<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Tests\Support;

use App\Modules\Identity\Models\User;
use App\Modules\Ledger\Actions\AddRuleToBudget;
use App\Modules\Ledger\Models\Book;
use App\Modules\Ledger\Models\BudgetPlan;
use App\Modules\Ledger\Models\Frequency;
use App\Modules\Ledger\Models\RecurringRule;
use App\Modules\Ledger\Support\BudgetMonth;
use Illuminate\Support\Facades\DB;

final class RuleBudgetScenario
{
    public const RENT = 'home.housing.rent';

    public const CHARGES = 'home.housing.charges';

    public const DEFAULT_START = '2026-11-01';

    public static function setUp(): void
    {
        BudgetScenario::setUp();
        LedgerScenario::leaf(self::RENT);
        LedgerScenario::leaf(self::CHARGES);
    }

    /**
     * @return array{0: User, 1: Book}
     */
    public static function start(): array
    {
        self::setUp();
        $user = User::factory()->create();

        return [$user, LedgerScenario::personalBook($user)];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function rule(User $user, Book $book, string $code, array $attributes = []): RecurringRule
    {
        $startsOn = $attributes['starts_on'] ?? self::DEFAULT_START;

        return RecurringRule::factory()
            ->inBook($book)
            ->in(LedgerScenario::category($code))
            ->by($user)
            ->create([
                'amount' => 650_000,
                'frequency' => Frequency::Monthly,
                'interval' => 1,
                'ends_on' => null,
                'next_due_on' => $startsOn,
                ...$attributes,
                'starts_on' => $startsOn,
            ]);
    }

    public static function add(User $user, Book $book, RecurringRule $rule): void
    {
        DB::transaction(fn () => app(AddRuleToBudget::class)->handle($book, $user, $rule));
    }

    /**
     * @return array{0: ?int, 1: ?int}
     */
    public static function headerOf(Book $book, string $month): array
    {
        $plan = BudgetPlan::of($book, BudgetMonth::parse($month))->first();

        return [$plan?->expected_income, $plan?->planned_saving];
    }

    public static function plansIn(Book $book): int
    {
        return BudgetPlan::query()->where('book_id', $book->id)->count();
    }
}
