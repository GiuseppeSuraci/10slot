<?php

namespace App\Repositories;

use App\Models\CalibrationRun;

class CalibrationRunRepository
{
    public function findOrFail(string $id): CalibrationRun
    {
        return CalibrationRun::query()->with(['trainingRun.featureSetVersion'])->findOrFail($id);
    }
}
