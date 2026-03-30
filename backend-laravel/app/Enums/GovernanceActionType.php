<?php

namespace App\Enums;

enum GovernanceActionType: string
{
    case Evaluate = 'evaluate';
    case Promote = 'promote';
    case ForcePromote = 'force_promote';
    case Retire = 'retire';
    case UpdateSettings = 'update_settings';
    case ShadowCreate = 'shadow_create';
    case ShadowObserve = 'shadow_observe';
    case ApprovalRequestCreate = 'approval_request_create';
    case ApprovalApprove = 'approval_approve';
    case ApprovalReject = 'approval_reject';
    case Rollback = 'rollback';
    case MonitorEvent = 'monitor_event';
}
