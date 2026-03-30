<?php

namespace App\Enums;

enum ApprovalRequestStatus: string
{
    case Open = 'open';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
}
