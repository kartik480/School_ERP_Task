<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'PRESENT';
    case Absent = 'ABSENT';
    case Late = 'LATE';
    case Excused = 'EXCUSED';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function icon(): string
    {
        return match ($this) {
            self::Present => '✓', self::Absent => '✕', self::Late => '◷', self::Excused => 'i',
        };
    }

    /** Tailwind classes; dark text on light fill keeps contrast above 4.5:1. */
    public function classes(): string
    {
        return match ($this) {
            self::Present => 'bg-green-100 text-green-900 border-green-700',
            self::Absent => 'bg-red-100 text-red-900 border-red-700',
            self::Late => 'bg-amber-100 text-amber-900 border-amber-700',
            self::Excused => 'bg-sky-100 text-sky-900 border-sky-700',
        };
    }
}
