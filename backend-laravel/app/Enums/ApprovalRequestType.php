<?php

namespace App\Enums;

enum ApprovalRequestType: string
{
    case Promotion = 'promotion';
    case ShadowPromotion = 'shadow_promotion';
}
