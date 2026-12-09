<?php

namespace App\Enums;

enum StatusTransaksi: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }

    public function canBeCancelled(): bool
    {
        return $this === self::Pending;
    }
}
