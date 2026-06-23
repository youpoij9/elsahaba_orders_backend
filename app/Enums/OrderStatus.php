<?php

namespace App\Enums;

enum OrderStatus: string {
    case AwaitingApproval = 'awaiting_approval';
    case PendingPreparation = 'pending_preparation';
    case ReadyForReview = 'ready_for_review';
    case Dispatched = 'dispatched';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
}
