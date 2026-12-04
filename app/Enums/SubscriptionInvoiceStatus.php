<?php

namespace App\Enums;

enum SubscriptionInvoiceStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Void = 'void';
    case Uncollectible = 'uncollectible';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Issued => 'Issued',
            self::PartiallyPaid => 'Partially paid',
            self::Paid => 'Paid',
            self::Overdue => 'Overdue',
            self::Void => 'Void',
            self::Uncollectible => 'Uncollectible',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Paid => 'bg-success-subtle text-success',
            self::Issued => 'bg-primary-subtle text-primary',
            self::Draft => 'bg-secondary-subtle text-secondary',
            self::PartiallyPaid, self::Overdue => 'bg-warning-subtle text-warning',
            self::Void, self::Uncollectible => 'bg-danger-subtle text-danger',
        };
    }

    public function isSettled(): bool
    {
        return $this === self::Paid;
    }
}
