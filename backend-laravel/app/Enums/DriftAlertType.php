<?php

namespace App\Enums;

enum DriftAlertType: string
{
    case PerformanceDegradation = 'performance_degradation';
    case BenchmarkDrift = 'benchmark_drift';
    case PersistentRegression = 'persistent_regression';
}
