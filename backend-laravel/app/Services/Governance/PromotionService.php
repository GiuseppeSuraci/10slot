<?php

namespace App\Services\Governance;

use App\DTOs\Governance\PromoteCandidateRequestData;

class PromotionService
{
    public function __construct(
        private readonly ActiveModelService $activeModelService,
    ) {
    }

    public function promote(PromoteCandidateRequestData $requestData): array
    {
        return $this->activeModelService->promote($requestData);
    }
}
