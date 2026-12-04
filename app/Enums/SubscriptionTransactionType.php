<?php

namespace App\Enums;

enum SubscriptionTransactionType: string
{
    case Charge = 'charge';
    case Renewal = 'renewal';
    case Refund = 'refund';
    case Adjustment = 'adjustment';
}
