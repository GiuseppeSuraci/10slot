<?php

namespace App\Services\Training;

class MlflowRunLinkService
{
    public function makeUrl(?string $runId): ?string
    {
        if ($runId === null || $runId === '') {
            return null;
        }

        return rtrim((string) config('services.mlflow.ui_url', env('MLFLOW_UI_URL', 'http://localhost:5001')), '/').'/#/experiments/0/runs/'.$runId;
    }
}
