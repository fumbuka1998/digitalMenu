<?php

namespace App\Enums;

enum SubscriptionCreditNoteStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Issued => 'Issued',
            self::Void => 'Void',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Issued => 'bg-success-subtle text-success',
            self::Draft => 'bg-secondary-subtle text-secondary',
            self::Void => 'bg-danger-subtle text-danger',
        };
    }
}
