<?php

namespace App\Services;

final readonly class SpreadsheetNumber
{
    public function __construct(public string $value) {}

    public function __toString(): string
    {
        return $this->value;
    }
}
