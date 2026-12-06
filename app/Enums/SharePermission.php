<?php

namespace App\Enums;

enum SharePermission: string
{
    case View = 'view';
    case Edit = 'edit';

    public function label(): string
    {
        return match ($this) {
            self::View => 'Can View',
            self::Edit => 'Can Edit',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::View => 'Anyone with the link can read this note.',
            self::Edit => 'Anyone with the link can edit title, Markdown, and checklists.',
        };
    }
}
