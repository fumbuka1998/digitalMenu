<?php

namespace App\Enums;

enum CashMovementType: string
{
    case CashIn = 'cash_in';
    case CashOut = 'cash_out';
    case CashDrop = 'cash_drop';
}
