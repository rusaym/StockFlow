<?php

namespace App\Enums;

enum LocationType: string
{
    case Warehouse = 'warehouse';
    case Shop = 'shop';

    public function label(): string
    {
        return match ($this) {
            self::Warehouse => 'Warehouse',
            self::Shop => 'Shop',
        };
    }
}
