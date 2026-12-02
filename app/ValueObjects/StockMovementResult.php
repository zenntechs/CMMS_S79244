<?php

namespace App\ValueObjects;

use App\Models\SpareMovement;

class StockMovementResult
{
    public function __construct(
        public readonly SpareMovement $movement,
        public readonly bool $replayed = false,
    ) {}
}
