<?php

use App\Http\Controllers\Api\DrawController;
use App\Http\Controllers\Api\DrawIngestController;
use App\Http\Controllers\Api\DriftAlertController;
use App\Http\Controllers\Api\FeatureBuildController;
use App\Http\Controllers\Api\FeatureSetComparisonController;
use App\Http\Controllers\Api\FeatureSetController;
use App\Http\Controllers\Api\FeatureUsefulnessController;
use App\Http\Controllers\Api\FeatureValueController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\BenchmarkController;
use App\Http\Controllers\Api\BacktestRunController;
use App\Http\Controllers\Api\ImprovementDashboardController;
use App\Http\Controllers\Api\ModelRegistryController;
use App\Http\Controllers\Api\CalibrationController;
use App\Http\Controllers\Api\PolicyCenterController;
use App\Http\Controllers\Api\PromotionWorkflowController;
use App\Http\Controllers\Api\RunComparisonController;
use App\Http\Controllers\Api\RunReportController;
use App\Http\Controllers\Api\ActiveModelController;
use App\Http\Controllers\Api\ActiveMonitoringController;
use App\Http\Controllers\Api\ApprovalRequestController;
use App\Http\Controllers\Api\AutoActionController;
use App\Http\Controllers\Api\DataQualityController;
use App\Http\Controllers\Api\DataSourceController;
use App\Http\Controllers\Api\DevOfficialSourceController;
use App\Http\Controllers\Api\CandidateEvaluationController;
use App\Http\Controllers\Api\GovernanceController;
use App\Http\Controllers\Api\HousekeepingController;
use App\Http\Controllers\Api\OrchestrationController;
use App\Http\Controllers\Api\RollbackController;
use App\Http\Controllers\Api\ScheduledJobController;
use App\Http\Controllers\Api\ShadowRunController;
use App\Http\Controllers\Api\SystemModeController;
use App\Http\Controllers\Api\SourceSyncController;
use App\Http\Controllers\Api\TrainingComparisonController;
use App\Http\Controllers\Api\TrainingRankingController;
use App\Http\Controllers\Api\TrainingRunController;
use Illuminate\Support\Facades\Route;

Route::prefix('health')->group(function (): void {
    Route::get('/', [HealthController::class, 'index']);
    Route::get('/dependencies', [HealthController::class, 'dependencies']);
});

Route::prefix('dev-official-source')->group(function (): void {
    Route::get('/health', [DevOfficialSourceController::class, 'health']);
    Route::get('/draws', [DevOfficialSourceController::class, 'draws']);
    Route::get('/draws/latest', [DevOfficialSourceController::class, 'latest']);
});

Route::prefix('ingest/draws')->group(function (): void {
    Route::post('/local-json', [DrawIngestController::class, 'ingestLocalJson']);
    Route::post('/local-csv', [DrawIngestController::class, 'ingestLocalCsv']);
});

Route::get('/data-sources', [DataSourceController::class, 'index']);
Route::get('/data-sources/{id}', [DataSourceController::class, 'show']);
Route::post('/data-sources/{id}/health-check', [DataSourceController::class, 'healthCheck']);
Route::post('/data-sources/{id}/probe-json', [DataSourceController::class, 'probeJson']);
Route::get('/data-sources/{id}/parser-status', [DataSourceController::class, 'parserStatus']);

Route::get('/source-sync-runs', [SourceSyncController::class, 'index']);
Route::post('/source-sync-runs', [SourceSyncController::class, 'store']);
Route::get('/source-sync-runs/{id}', [SourceSyncController::class, 'show']);
Route::post('/source-sync-runs/incremental', [SourceSyncController::class, 'incremental']);
Route::post('/source-sync-runs/backfill', [SourceSyncController::class, 'backfill']);
Route::post('/source-sync-runs/gap-backfill', [SourceSyncController::class, 'gapBackfill']);
Route::post('/source-sync-runs/discover-progressivi', [SourceSyncController::class, 'discoverProgressivi']);

Route::get('/data-quality/issues', [DataQualityController::class, 'issues']);
Route::get('/data-quality/issues/{id}', [DataQualityController::class, 'showIssue']);
Route::get('/data-quality/summary', [DataQualityController::class, 'summary']);
Route::get('/data-quality/gaps', [DataQualityController::class, 'gaps']);

Route::get('/draws', [DrawController::class, 'index']);
Route::get('/draws/analytics/summary', [DrawController::class, 'analytics']);
Route::get('/draws/{draw}', [DrawController::class, 'show']);

Route::get('/feature-sets', [FeatureSetController::class, 'index']);
Route::post('/feature-sets', [FeatureSetController::class, 'store']);
Route::post('/feature-sets/advanced-default', [FeatureSetController::class, 'storeAdvancedDefault']);
Route::get('/feature-sets/{featureSetVersion}', [FeatureSetController::class, 'show']);
Route::put('/feature-sets/{featureSetVersion}', [FeatureSetController::class, 'update']);
Route::get('/feature-sets/{featureSetVersion}/comparison/{otherId}', [FeatureSetController::class, 'compare']);

Route::get('/feature-build-runs', [FeatureBuildController::class, 'index']);
Route::post('/feature-build-runs', [FeatureBuildController::class, 'store']);
Route::get('/feature-build-runs/{featureBuildRun}', [FeatureBuildController::class, 'show']);
Route::get('/feature-build-runs/{featureBuildRun}/values', [FeatureBuildController::class, 'values']);

Route::get('/feature-values', [FeatureValueController::class, 'index']);
Route::get('/feature-values/{featureValue}', [FeatureValueController::class, 'show']);

Route::get('/feature-usefulness-runs', [FeatureUsefulnessController::class, 'index']);
Route::post('/feature-usefulness-runs', [FeatureUsefulnessController::class, 'store']);
Route::get('/feature-usefulness-runs/{id}', [FeatureUsefulnessController::class, 'show']);

Route::post('/feature-set-comparisons', [FeatureSetComparisonController::class, 'store']);
Route::get('/feature-set-comparisons/{id}', [FeatureSetComparisonController::class, 'show']);

Route::get('/benchmarks', [BenchmarkController::class, 'index']);
Route::post('/benchmarks/seed-defaults', [BenchmarkController::class, 'seedDefaults']);

Route::get('/training-runs', [TrainingRunController::class, 'index']);
Route::post('/training-runs', [TrainingRunController::class, 'store']);
Route::post('/training-runs/multimodel', [TrainingRunController::class, 'storeMultimodel']);
Route::get('/training-runs/{id}', [TrainingRunController::class, 'show']);
Route::post('/training-comparisons', [TrainingComparisonController::class, 'store']);
Route::get('/training-comparisons/{id}', [TrainingComparisonController::class, 'show']);
Route::get('/training-rankings', [TrainingRankingController::class, 'index']);
Route::get('/training-rankings/{id}', [TrainingRankingController::class, 'show']);
Route::post('/calibration-runs', [CalibrationController::class, 'store']);
Route::get('/calibration-runs/{id}', [CalibrationController::class, 'show']);

Route::get('/models', [ModelRegistryController::class, 'index']);
Route::get('/models/{id}', [ModelRegistryController::class, 'show']);

Route::get('/backtest-runs', [BacktestRunController::class, 'index']);
Route::post('/backtest-runs', [BacktestRunController::class, 'store']);
Route::get('/backtest-runs/{id}', [BacktestRunController::class, 'show']);
Route::get('/backtest-runs/{id}/windows', [BacktestRunController::class, 'windows']);
Route::get('/backtest-runs/{id}/predictions', [BacktestRunController::class, 'predictions']);
Route::get('/backtest-runs/{id}/report', [RunReportController::class, 'showForBacktestRun']);

Route::get('/improvement-dashboard', [ImprovementDashboardController::class, 'dashboard']);
Route::get('/improvement-events', [ImprovementDashboardController::class, 'events']);

Route::post('/run-comparisons', [RunComparisonController::class, 'store']);
Route::get('/run-comparisons/{id}', [RunComparisonController::class, 'show']);

Route::get('/run-reports', [RunReportController::class, 'index']);
Route::get('/run-reports/{id}', [RunReportController::class, 'show']);

Route::get('/candidates', [CandidateEvaluationController::class, 'index']);
Route::get('/candidates/{modelRegistryId}', [CandidateEvaluationController::class, 'show']);
Route::post('/candidates/{modelRegistryId}/evaluate', [CandidateEvaluationController::class, 'evaluate']);

Route::get('/governance/settings', [GovernanceController::class, 'settings']);
Route::put('/governance/settings', [GovernanceController::class, 'updateSettings']);
Route::get('/governance/actions', [GovernanceController::class, 'actions']);

Route::get('/active-model', [ActiveModelController::class, 'current']);
Route::get('/active-model/history', [ActiveModelController::class, 'history']);
Route::post('/active-model/promote', [ActiveModelController::class, 'promote']);

Route::get('/shadow-runs', [ShadowRunController::class, 'index']);
Route::post('/shadow-runs', [ShadowRunController::class, 'store']);
Route::get('/shadow-runs/{id}', [ShadowRunController::class, 'show']);
Route::post('/shadow-runs/{id}/observe', [ShadowRunController::class, 'observe']);
Route::get('/shadow-runs/{id}/observations', [ShadowRunController::class, 'observations']);

Route::get('/approval-requests', [ApprovalRequestController::class, 'index']);
Route::post('/approval-requests', [ApprovalRequestController::class, 'store']);
Route::get('/approval-requests/{id}', [ApprovalRequestController::class, 'show']);
Route::post('/approval-requests/{id}/approve', [ApprovalRequestController::class, 'approve']);
Route::post('/approval-requests/{id}/reject', [ApprovalRequestController::class, 'reject']);

Route::get('/rollback-events', [RollbackController::class, 'index']);
Route::post('/rollback', [RollbackController::class, 'store']);

Route::get('/active-monitoring', [ActiveMonitoringController::class, 'index']);
Route::get('/active-monitoring/events', [ActiveMonitoringController::class, 'events']);

Route::get('/system/mode', [SystemModeController::class, 'show']);
Route::put('/system/mode', [SystemModeController::class, 'update']);

Route::get('/policies', [PolicyCenterController::class, 'index']);
Route::put('/policies', [PolicyCenterController::class, 'update']);
Route::get('/policies/{group}', [PolicyCenterController::class, 'show']);

Route::get('/promotion-workflow', [PromotionWorkflowController::class, 'index']);
Route::get('/promotion-workflow/{modelRegistryId}', [PromotionWorkflowController::class, 'show']);

Route::get('/drift-alerts', [DriftAlertController::class, 'index']);
Route::get('/drift-alerts/{id}', [DriftAlertController::class, 'show']);
Route::post('/drift-alerts/analyze-active', [DriftAlertController::class, 'analyzeActive']);

Route::get('/orchestration/status', [OrchestrationController::class, 'status']);
Route::get('/orchestration/runs', [OrchestrationController::class, 'index']);
Route::get('/orchestration/runs/{id}', [OrchestrationController::class, 'show']);
Route::post('/orchestration/run-cycle', [OrchestrationController::class, 'runCycle']);

Route::get('/scheduled-jobs', [ScheduledJobController::class, 'index']);
Route::put('/scheduled-jobs/{jobKey}', [ScheduledJobController::class, 'update']);
Route::post('/scheduled-jobs/{jobKey}/run-now', [ScheduledJobController::class, 'runNow']);

Route::get('/auto-actions', [AutoActionController::class, 'index']);

Route::get('/housekeeping/runs', [HousekeepingController::class, 'index']);
Route::post('/housekeeping/run-now', [HousekeepingController::class, 'runNow']);
