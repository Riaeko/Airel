<?php

namespace App\Enums;

enum PageStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InProgress => 'In Progress',
            self::Review => 'In Review',
            self::Completed => 'Completed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => '#94a3b8',
            self::InProgress => '#3b82f6',
            self::Review => '#f59e0b',
            self::Completed => '#10b981',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
