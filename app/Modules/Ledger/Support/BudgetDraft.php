<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Support;

use App\Modules\Ledger\Models\BudgetPlan;
use App\Modules\Ledger\Models\CategoryType;
use InvalidArgumentException;

final class BudgetDraft
{
    private const GROUP_SEGMENTS = 2;

    private const SEPARATOR = '.';

    /**
     * @param  array<string, DraftLine>  $lines
     */
    private function __construct(
        private readonly CategoryIndex $categories,
        private ?int $expectedIncome,
        private ?int $plannedSaving,
        private readonly ?int $storedIncome,
        private readonly ?int $storedSaving,
        private array $lines,
    ) {}

    public static function empty(CategoryIndex $categories): self
    {
        return new self($categories, null, null, null, null, []);
    }

    /**
     * @param  array<string, int>  $planned  amount by category code
     */
    public static function stored(CategoryIndex $categories, ?int $expectedIncome, ?int $plannedSaving, array $planned): self
    {
        $lines = [];

        foreach ($planned as $code => $amount) {
            $category = $categories->byCode($code) ?? throw new InvalidArgumentException("Unknown category {$code}.");
            $lines[$code] = new DraftLine($code, $category->id, $amount, $amount);
        }

        return new self($categories, $expectedIncome, $plannedSaving, $expectedIncome, $plannedSaving, $lines);
    }

    public static function fromPlan(CategoryIndex $categories, BudgetPlan $plan): self
    {
        $planned = [];

        foreach ($plan->lines as $line) {
            $code = $categories->codeOf($line->category_id);

            if ($code !== null) {
                $planned[$code] = $line->planned;
            }
        }

        return self::stored($categories, $plan->expected_income, $plan->planned_saving, $planned);
    }

    /**
     * @param  iterable<RuleContribution>  $contributions
     */
    public static function fromRules(CategoryIndex $categories, iterable $contributions): self
    {
        $draft = self::empty($categories);

        foreach ($contributions as $contribution) {
            $draft->add($contribution);
        }

        return $draft;
    }

    public function add(RuleContribution $contribution): void
    {
        if ($contribution->type === CategoryType::Expense) {
            $this->addExpense($contribution);
        } elseif ($contribution->type === CategoryType::Income) {
            $this->expectedIncome = $this->capped(($this->expectedIncome ?? 0) + $contribution->amount);
        } else {
            $this->plannedSaving = $this->capped(($this->plannedSaving ?? 0) + $contribution->amount);
        }
    }

    public function isEmpty(): bool
    {
        return $this->lines === [] && $this->expectedIncome === null && $this->plannedSaving === null;
    }

    public function isChanged(): bool
    {
        return $this->headerChanged() || $this->changedLines() !== [];
    }

    public function headerChanged(): bool
    {
        return $this->expectedIncome !== $this->storedIncome || $this->plannedSaving !== $this->storedSaving;
    }

    public function expectedIncome(): ?int
    {
        return $this->expectedIncome;
    }

    public function plannedSaving(): ?int
    {
        return $this->plannedSaving;
    }

    /**
     * @return list<DraftLine>
     */
    public function changedLines(): array
    {
        return array_values(array_filter($this->lines, fn (DraftLine $line): bool => $line->isChanged()));
    }

    /**
     * @return array{expectedIncome: ?int, plannedSaving: ?int, lines: array<string, int>}
     */
    public function plan(): array
    {
        $lines = [];

        foreach ($this->lines as $code => $line) {
            $lines[$code] = $line->planned;
        }

        ksort($lines);

        return ['expectedIncome' => $this->expectedIncome, 'plannedSaving' => $this->plannedSaving, 'lines' => $lines];
    }

    private function addExpense(RuleContribution $contribution): void
    {
        $line = $this->coveringLine($contribution->categoryCode) ?? $this->newGroupLine($contribution->categoryCode);

        if ($line !== null) {
            $line->planned = $this->capped($line->planned + $contribution->amount);
        }
    }

    private function coveringLine(string $code): ?DraftLine
    {
        foreach ($this->lines as $line) {
            if ($line->code === $code || str_starts_with($code, $line->code.self::SEPARATOR)) {
                return $line;
            }
        }

        return null;
    }

    private function newGroupLine(string $code): ?DraftLine
    {
        $group = $this->groupOf($code);
        $category = $this->categories->byCode($group);

        if ($category === null || $category->isRetired()) {
            return null;
        }

        $line = new DraftLine($group, $category->id, 0, null);
        $this->lines[$group] = $line;

        return $line;
    }

    private function groupOf(string $code): string
    {
        return implode(self::SEPARATOR, array_slice(explode(self::SEPARATOR, $code), 0, self::GROUP_SEGMENTS));
    }

    private function capped(int $amount): int
    {
        return min($amount, Amounts::MAX);
    }
}
