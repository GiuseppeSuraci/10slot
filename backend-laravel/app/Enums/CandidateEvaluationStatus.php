<?php

namespace App\Enums;

enum CandidateEvaluationStatus: string
{
    case Promotable = 'promotable';
    case Watchlist = 'watchlist';
    case NotPromotable = 'not_promotable';
    case Rejected = 'rejected';
}
