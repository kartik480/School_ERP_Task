<?php

namespace App\Enums;

enum CorrectionStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => '…', self::Approved => '✓', self::Rejected => '✕',
        };
    }

    public function classes(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-900 border-amber-700',
            self::Approved => 'bg-green-100 text-green-900 border-green-700',
            self::Rejected => 'bg-red-100 text-red-900 border-red-700',
        };
    }
}
