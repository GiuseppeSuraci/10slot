<?php

namespace App\Enums;

enum AutoActionType: string
{
    case CandidateEvaluationRefresh = 'candidate_evaluation_refresh';
    case ShadowReadinessReview = 'shadow_readiness_review';
    case AutoOpenApprovalRequest = 'auto_open_approval_request';
    case DriftAnalysis = 'drift_analysis';
    case AutoPromotionAttempt = 'auto_promotion_attempt';
    case AutoPromotionCompleted = 'auto_promotion_completed';
    case Housekeeping = 'housekeeping';
}
