<?php

namespace App\Enums;

enum PromotionWorkflowState: string
{
    case Candidate = 'candidate';
    case Watchlist = 'watchlist';
    case Shadow = 'shadow';
    case ApprovalPending = 'approval_pending';
    case PromotionReady = 'promotion_ready';
    case Active = 'active';
    case Retired = 'retired';
    case Rejected = 'rejected';
}
