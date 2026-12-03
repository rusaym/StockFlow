<?php

namespace App\Enums;

enum MovementType: string
{
    case Receipt = 'receipt';
    case Issue = 'issue';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Receipt',
            self::Issue => 'Issue',
            self::TransferIn => 'Transfer in',
            self::TransferOut => 'Transfer out',
            self::Adjustment => 'Stock count',
        };
    }

    /**
     * Tailwind classes for the type badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Receipt => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Issue => 'bg-rose-50 text-rose-700 ring-rose-200',
            self::TransferIn, self::TransferOut => 'bg-sky-50 text-sky-700 ring-sky-200',
            self::Adjustment => 'bg-amber-50 text-amber-800 ring-amber-200',
        };
    }
}
