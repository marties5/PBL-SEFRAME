<?php

namespace App\Enums;

/**
 * Status siklus hidup untuk promo dan rate (maker-checker).
 */
enum ApprovalStatus: string
{
    case Draft = 'DRAFT';
    case Pending = 'PENDING';
    case Active = 'ACTIVE';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Paused = 'PAUSED';
    case Ended = 'ENDED';
}
