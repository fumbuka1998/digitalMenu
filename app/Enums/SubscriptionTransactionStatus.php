<?php

namespace App\Enums;

enum SubscriptionTransactionStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Succeeded => 'Succeeded',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Succeeded => 'bg-success-subtle text-success',
            self::Pending => 'bg-warning-subtle text-warning',
            self::Failed => 'bg-danger-subtle text-danger',
            self::Refunded => 'bg-info-subtle text-info',
        };
    }
}
