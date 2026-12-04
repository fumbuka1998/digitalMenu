<?php

namespace App\Enums;

enum TenantStatus: string
{
    case Pending = 'pending';
    case Trial = 'trial';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';
    case Archived = 'archived';

    /**
     * Statuses allowed to use operational modules (SS-SRS SS-FR-TEN-003).
     */
    public function allowsOperations(): bool
    {
        return in_array($this, [self::Trial, self::Active, self::PastDue], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Trial => 'Trial',
            self::Active => 'Active',
            self::PastDue => 'Past due',
            self::Suspended => 'Suspended',
            self::Cancelled => 'Cancelled',
            self::Archived => 'Archived',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'bg-success-subtle text-success',
            self::Trial => 'bg-info-subtle text-info',
            self::Pending => 'bg-secondary-subtle text-secondary',
            self::PastDue => 'bg-warning-subtle text-warning',
            self::Suspended, self::Cancelled, self::Archived => 'bg-danger-subtle text-danger',
        };
    }
}
