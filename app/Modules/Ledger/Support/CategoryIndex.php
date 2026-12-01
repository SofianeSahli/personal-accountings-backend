<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Support;

use App\Modules\Ledger\Models\Category;

final readonly class CategoryIndex
{
    /**
     * @param  array<string, Category>  $byCode
     * @param  array<string, string>  $codeById
     */
    private function __construct(
        private array $byCode,
        private array $codeById,
    ) {}

    /**
     * @param  iterable<Category>  $categories
     */
    public static function of(iterable $categories): self
    {
        $byCode = [];
        $codeById = [];

        foreach ($categories as $category) {
            $byCode[$category->code] = $category;
            $codeById[$category->id] = $category->code;
        }

        return new self($byCode, $codeById);
    }

    public function byCode(string $code): ?Category
    {
        return $this->byCode[$code] ?? null;
    }

    public function codeOf(string $id): ?string
    {
        return $this->codeById[$id] ?? null;
    }
}
