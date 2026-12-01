<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Support;

final class DraftLine
{
    public function __construct(
        public readonly string $code,
        public readonly string $categoryId,
        public int $planned,
        public readonly ?int $stored,
    ) {}

    public function isChanged(): bool
    {
        return $this->stored !== $this->planned;
    }

    public function isNew(): bool
    {
        return $this->stored === null;
    }
}
