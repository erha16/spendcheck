<?php

namespace App\Services;

final readonly class SpreadsheetHyperlink
{
    public function __construct(public string $label, public string $target) {}
}
