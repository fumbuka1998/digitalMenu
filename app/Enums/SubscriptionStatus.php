<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PendingPayment = 'pending_payment';
    case PastDue = 'past_due';
    case GracePeriod = 'grace_period';
    case Paused = 'paused';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Trialing',
            self::Active => 'Active',
            self::PendingPayment => 'Pending payment',
            self::PastDue => 'Past due',
            self::GracePeriod => 'Grace period',
            self::Paused => 'Paused',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
            self::Suspended => 'Suspended',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active, self::Trialing => 'bg-success-subtle text-success',
            self::PendingPayment, self::PastDue, self::GracePeriod, self::Paused => 'bg-warning-subtle text-warning',
            self::Cancelled, self::Expired, self::Suspended => 'bg-danger-subtle text-danger',
        };
    }

    public function allowsService(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue, self::GracePeriod], true);
    }
}
