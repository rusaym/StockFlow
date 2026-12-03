<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Location;
use RuntimeException;

/**
 * Thrown when a movement would take more stock out of a location than it holds.
 */
class InsufficientStock extends RuntimeException
{
    public function __construct(
        public readonly Item $item,
        public readonly Location $location,
        public readonly string $available,
        public readonly string $requested,
    ) {
        parent::__construct(sprintf(
            'Only %s of %s at %s, cannot take out %s.',
            $item->quantityLabel($available), $item->name, $location->name, $item->quantityLabel($requested),
        ));
    }
}
