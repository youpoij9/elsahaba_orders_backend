<?php

namespace App\Enums;

enum OrderItemStatus: string {
    case Pending = 'pending';
    case Prepared = 'prepared';
    case ShortageUnresolved = 'shortage_unresolved';
    case CountCorrected = 'count_corrected';
    case ExcessReturned = 'excess_returned';
    case Discrepancy = 'discrepancy';
}
