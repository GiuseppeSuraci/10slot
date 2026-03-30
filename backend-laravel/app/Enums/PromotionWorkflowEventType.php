<?php

namespace App\Enums;

enum PromotionWorkflowEventType: string
{
    case EnteredWatchlist = 'entered_watchlist';
    case EnteredShadow = 'entered_shadow';
    case ShadowBecameReady = 'shadow_became_ready';
    case ApprovalRequested = 'approval_requested';
    case ApprovalApproved = 'approval_approved';
    case ApprovalRejected = 'approval_rejected';
    case MarkedPromotionReady = 'marked_promotion_ready';
    case PromotedToActive = 'promoted_to_active';
    case RetiredFromActive = 'retired_from_active';
    case RejectedByPolicy = 'rejected_by_policy';
}
