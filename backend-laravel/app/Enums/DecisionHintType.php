<?php

namespace App\Enums;

enum DecisionHintType: string
{
    case PromoteManually = 'promote_manually';
    case NeedsMoreData = 'needs_more_data';
    case ContinueTesting = 'continue_testing';
    case RejectCandidate = 'reject_candidate';
}
