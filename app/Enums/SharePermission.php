<?php

namespace App\Enums;

enum SharePermission: string
{
    case View = 'view';
    case Edit = 'edit';

    public function label(): string
    {
        return match ($this) {
            self::View => __('Can View'),
            self::Edit => __('Can Edit'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::View => __('Anyone with the link can read this note.'),
            self::Edit => __('Anyone with the link can edit title, Markdown, and checklists.'),
        };
    }
}
