<?php

namespace App\Enums;

enum OrderType: string {
    case CustomerOrder = 'customer_order';
    case VanAllocation = 'van_allocation';
}
