<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Ledger\Models\Book;
use App\Modules\Ledger\Models\BudgetPlan;
use App\Modules\Ledger\Models\BudgetPlanLine;
use App\Modules\Ledger\Models\Category;
use App\Modules\Ledger\Models\RecurringRule;
use App\Modules\Ledger\Support\BudgetDraft;
use App\Modules\Ledger\Support\BudgetMonth;
use App\Modules\Ledger\Support\CategoryIndex;
use App\Modules\Ledger\Support\DraftLine;
use App\Modules\Ledger\Support\RuleContribution;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use RuntimeException;

final class AddRuleToBudget
{
    private const MONTHS_AHEAD = 12;

    public function handle(Book $book, User $user, RecurringRule $rule): void
    {
        $rule->loadMissing('category');

        $window = $this->window($book);
        $plans = $this->lockedPlans($book, $window);
        $categories = CategoryIndex::of(Category::query()->get());

        $this->addToCurrentMonth($book, $user, $rule, $window[0], $plans->get($window[0]->first), $categories);

        foreach (array_slice($window, 1) as $month) {
            $plan = $plans->get($month->first);

            if ($plan !== null && ! $plan->isEmpty()) {
                $this->addContribution($plan, $user, $rule, $month, $categories);
            }
        }
    }

    /**
     * @return list<BudgetMonth>
     */
    private function window(Book $book): array
    {
        $current = BudgetMonth::current($book);

        return array_map(fn (int $ahead): BudgetMonth => $current->plusMonths($ahead), range(0, self::MONTHS_AHEAD));
    }

    /**
     * @param  list<BudgetMonth>  $window
     * @return Collection<string, BudgetPlan>
     */
    private function lockedPlans(Book $book, array $window): Collection
    {
        return BudgetPlan::query()
            ->where('book_id', $book->id)
            ->whereIn('month', array_map(fn (BudgetMonth $month): string => $month->first, $window))
            ->orderBy('month')
            ->lockForUpdate()
            ->with('lines')
            ->get()
            ->keyBy(fn (BudgetPlan $plan): string => $plan->month);
    }

    private function addToCurrentMonth(Book $book, User $user, RecurringRule $rule, BudgetMonth $month, ?BudgetPlan $plan, CategoryIndex $categories): void
    {
        if ($plan !== null && ! $plan->isEmpty()) {
            $this->addContribution($plan, $user, $rule, $month, $categories);

            return;
        }

        $draft = BudgetDraft::fromRules($categories, $this->liveContributionsIn($book, $month));

        if ($draft->isEmpty()) {
            return;
        }

        if ($plan !== null) {
            $this->save($plan, $draft, $user);

            return;
        }

        $this->create($book, $user, $rule, $month, $draft, $categories);
    }

    /**
     * @return list<RuleContribution>
     */
    private function liveContributionsIn(Book $book, BudgetMonth $month): array
    {
        $contributions = [];

        foreach (RecurringRule::query()->where('book_id', $book->id)->with('category')->get() as $live) {
            $contribution = RuleContribution::of($live, $month);

            if ($contribution !== null) {
                $contributions[] = $contribution;
            }
        }

        return $contributions;
    }

    private function addContribution(BudgetPlan $plan, User $user, RecurringRule $rule, BudgetMonth $month, CategoryIndex $categories): void
    {
        $contribution = RuleContribution::of($rule, $month);

        if ($contribution === null) {
            return;
        }

        $draft = BudgetDraft::fromPlan($categories, $plan);
        $draft->add($contribution);

        $this->save($plan, $draft, $user);
    }

    private function create(Book $book, User $user, RecurringRule $rule, BudgetMonth $month, BudgetDraft $draft, CategoryIndex $categories): void
    {
        try {
            $plan = BudgetPlan::query()->create([
                'book_id' => $book->id,
                'month' => $month->first,
                'expected_income' => $draft->expectedIncome(),
                'planned_saving' => $draft->plannedSaving(),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            $locked = BudgetPlan::of($book, $month)->lockForUpdate()->with('lines')->first()
                ?? throw new RuntimeException('Budget plan vanished during the race.');

            $this->addContribution($locked, $user, $rule, $month, $categories);

            return;
        }

        $this->insertLines($plan, $draft->changedLines());
    }

    private function save(BudgetPlan $plan, BudgetDraft $draft, User $user): void
    {
        if (! $draft->isChanged()) {
            return;
        }

        $plan->forceFill([
            'expected_income' => $draft->expectedIncome(),
            'planned_saving' => $draft->plannedSaving(),
            'updated_by' => $user->id,
        ])->touch();

        $added = [];

        foreach ($draft->changedLines() as $line) {
            if ($line->isNew()) {
                $added[] = $line;

                continue;
            }

            BudgetPlanLine::query()
                ->where('budget_plan_id', $plan->id)
                ->where('category_id', $line->categoryId)
                ->update(['planned' => $line->planned]);
        }

        $this->insertLines($plan, $added);
    }

    /**
     * @param  list<DraftLine>  $lines
     */
    private function insertLines(BudgetPlan $plan, array $lines): void
    {
        if ($lines === []) {
            return;
        }

        BudgetPlanLine::query()->insert(array_map(fn (DraftLine $line): array => [
            'id' => (new BudgetPlanLine)->newUniqueId(),
            'budget_plan_id' => $plan->id,
            'category_id' => $line->categoryId,
            'planned' => $line->planned,
        ], $lines));
    }
}
