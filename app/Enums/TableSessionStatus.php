<?php

namespace App\Enums;

enum TableSessionStatus: string
{
    case Open = 'open';
    case Closing = 'closing';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
}
