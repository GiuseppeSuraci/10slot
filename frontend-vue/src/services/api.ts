export interface HealthResponse {
  status: string
  service: string
  timestamp: string
  draws_count: number
}

export interface DependencyResponse {
  status: string
  dependencies: Record<string, unknown>
}

export interface DrawItem {
  id: number
  draw_ts: string
  draw_date?: string | null
  draw_time?: string | null
  official_progressivo_giornaliero?: number | null
  max_progressivo_giornaliero?: number | null
  numbers_count: number
  overtime_numbers_count?: number | null
  special_number?: number | null
  double_special_number?: number | null
  gong_number?: number | null
  is_special_contest?: boolean
  validation_status: string
  ingest_status: string
  row_checksum: string
}

export interface DrawNumberItem {
  id: number
  draw_id: number
  number_group?: string
  number: number
  position: number
  is_sorted: boolean
  created_at: string | null
}

export interface DrawDetailItem extends DrawItem {
  ingest_run_id: number | null
  data_source_id: number | null
  draw_date: string | null
  draw_time: string | null
  official_progressivo_giornaliero?: number | null
  max_progressivo_giornaliero?: number | null
  local_progressive_index: number | null
  numbers_json: number[] | null
  numbers_sorted_json: number[] | null
  overtime_numbers_json?: number[] | null
  overtime_numbers_count?: number | null
  special_number?: number | null
  double_special_number?: number | null
  gong_number?: number | null
  is_special_contest?: boolean
  source_name: string | null
  source_payload_json: Record<string, unknown> | null
  is_valid: boolean
  created_at: string
  updated_at: string
  numbers: DrawNumberItem[]
}

export interface PaginatedDrawsResponse {
  data: DrawItem[]
  total: number
  current_page: number
  last_page: number
  summary?: {
    total_draws: number
    first_draw_ts: string | null
    last_draw_ts: string | null
  }
}

export interface DrawAnalyticsNumberStat {
  number: number
  count?: number
  current_delay_draws?: number
  last_seen_draw_ts?: string | null
}

export interface DrawAnalyticsPairStat {
  pair: number[]
  count: number
}

export interface DrawAnalyticsCombinationStat {
  key: string
  label: string
  numbers: number[]
  rationale: string
}

export interface DrawAnalyticsSummaryResponse {
  draws_count: number
  analysis_generated_at: string
  window_sizes: Record<string, number>
  most_frequent_all_time: DrawAnalyticsNumberStat[]
  most_frequent_last_72: DrawAnalyticsNumberStat[]
  most_delayed_numbers: DrawAnalyticsNumberStat[]
  top_pairs_last_72: DrawAnalyticsPairStat[]
  candidate_combinations: DrawAnalyticsCombinationStat[]
}

export interface SourceSyncCheckpointItem {
  id: string
  data_source_id: number
  checkpoint_type: string
  last_synced_ts: string | null
  last_successful_run_id: string | null
  checkpoint_json: Record<string, unknown> | null
}

export interface DataSourceHealthCheckItem {
  id: string
  data_source_id: number
  status: string
  latency_ms: number | null
  details_json: Record<string, unknown> | null
  checked_at: string
}

export interface DataSourceParserStatus {
  adapter: string | null
  parser_strategy: string | null
  last_successful_parse: string | null
  last_parse_error: DataQualityIssueItem | null
  health_status: string | null
  reliability_level: string | null
  parser_version: string | null
  compatibility_score: number | null
}

export interface DataSourceItem {
  id: number
  code: string
  name: string
  source_type: string
  base_url: string | null
  parse_config: Record<string, unknown> | null
  latest_health?: DataSourceHealthCheckItem | null
  latest_checkpoint?: SourceSyncCheckpointItem | null
  latest_sync?: SourceSyncRunItem | null
  parser_status?: DataSourceParserStatus | null
}

export interface SourceSyncRunItem {
  id: string
  data_source_id: number
  data_source?: DataSourceItem
  sync_type: string
  sync_scope: string
  requested_start_ts: string | null
  requested_end_ts: string | null
  actual_start_ts: string | null
  actual_end_ts: string | null
  status: string
  fetched_count: number
  inserted_count: number
  updated_count: number
  rejected_count: number
  duplicate_count: number
  gap_count: number
  quality_score: number | null
  checksum: string | null
  error_summary: string | null
  quality_summary_json: Record<string, unknown> | null
  meta: Record<string, unknown> | null
  started_at: string
  finished_at: string | null
}

export interface DataQualityIssueItem {
  id: string
  data_source_id: number | null
  source_sync_run_id: string | null
  issue_type: string
  severity: string
  draw_id: number | null
  draw_ts: string | null
  issue_key: string | null
  summary: string
  payload_json: Record<string, unknown> | null
  status: string
  detected_at: string
}

export interface SourceGapReportItem {
  id: string
  data_source_id: number
  source_sync_run_id: string | null
  gap_start_ts: string
  gap_end_ts: string
  expected_draws_count: number
  missing_draws_count: number
  status: string
  payload_json: Record<string, unknown> | null
}

export interface DataQualitySummaryResponse {
  latest_sync_summary: Record<string, unknown> | null
  quality_score: number | null
  open_issues_count: number
  critical_issues_count: number
  latest_gap_count: number
  latest_health_status: Array<Record<string, unknown>>
}

export interface ProgressiviDiscoveryResponse {
  date: string
  valid_progressivi: number[]
  scanned_progressivi: number
  stop_reason: string
  warnings: string[]
}

export interface JsonProbeResponse {
  availability: string
  parser_version: string | null
  compatibility_score: number
  preview_count: number
  warnings: string[]
  sample_progressivi_found: number[]
  health_check: DataSourceHealthCheckItem
}

export interface FeatureSet {
  id: number
  code: string
  name: string
  version: string
  status: string
  description: string | null
  lookback_config: Record<string, unknown>
  feature_schema: {
    feature_names?: string[]
    target_names?: string[]
    [key: string]: unknown
  }
  build_params: Record<string, unknown> | null
  point_in_time_safe: boolean
  created_at: string
  updated_at: string
}

export interface FeatureBuildAudit {
  id: number
  action: string
  payload_json: Record<string, unknown> | null
  created_at: string
}

export interface FeatureBuildRun {
  id: string
  feature_set_version_id: number
  feature_set_version?: FeatureSet
  status: string
  started_at: string
  finished_at: string | null
  draw_range_start_ts: string | null
  draw_range_end_ts: string | null
  total_draws_processed: number
  total_rows_generated: number
  completeness_ratio: number | null
  checksum: string | null
  error_summary: string | null
  meta: Record<string, unknown> | null
  audits?: FeatureBuildAudit[]
  created_at: string
}

export interface FeatureUsefulnessItem {
  id: string
  feature_usefulness_run_id: string
  feature_name: string
  feature_group: string | null
  usefulness_score: number | null
  stability_score: number | null
  redundancy_score: number | null
  null_ratio: number | null
  recommendation: string | null
  summary_json: Record<string, unknown> | null
  created_at: string
}

export interface FeatureUsefulnessRun {
  id: string
  feature_set_version_id: number
  feature_set_version?: FeatureSet
  source_training_run_id: string | null
  source_backtest_run_id: string | null
  status: string
  method: string
  summary_json: Record<string, unknown> | null
  items?: FeatureUsefulnessItem[]
  created_at: string
  updated_at: string
}

export interface FeatureSetComparison {
  id: string
  primary_feature_set_version_id: number
  secondary_feature_set_version_id: number
  comparison_scope: string
  comparison_json: Record<string, unknown>
  primary_feature_set_version?: FeatureSet
  secondary_feature_set_version?: FeatureSet
  created_at: string
  updated_at: string
}

export interface FeatureValueItem {
  id: number
  draw_id: number
  number: number
  feature_vector: Record<string, unknown>
  target_vector: Record<string, unknown>
  dataset_role: string | null
  generated_at: string
  checksum: string | null
}

export interface PaginatedResponse<T> {
  data: T[]
  total: number
  current_page: number
  last_page: number
}

export interface BenchmarkItem {
  id: number
  code: string
  name: string
  benchmark_type: string
  description: string | null
  params: Record<string, unknown> | null
  status: string
  is_default: boolean
}

export interface TrainingRunItem {
  id: string
  feature_set_version_id: number
  feature_set_version?: FeatureSet
  feature_build_run_id: string
  feature_build_run?: FeatureBuildRun
  train_rows: number
  validation_rows: number
  algorithm: string
  algorithm_family?: string
  algorithm_name?: string
  algorithm_version: string
  training_mode?: string
  calibration_enabled?: boolean
  calibration_method?: string | null
  status: string
  started_at: string
  finished_at: string | null
  dataset_start_ts: string | null
  dataset_end_ts: string | null
  hyperparams: Record<string, unknown> | null
  ranking_policy: Record<string, unknown> | null
  metrics: Record<string, unknown> | null
  benchmark_metrics: Record<string, unknown> | null
  mlflow_run_id: string | null
  mlflow_url?: string | null
  artifact_uri: string | null
  model_registry?: ModelRegistryItem
  audits?: FeatureBuildAudit[]
}

export interface TrainingModelComparisonItem {
  id: string
  comparison_scope: string
  primary_training_run_id: string
  secondary_training_run_id: string | null
  comparison_json: Record<string, unknown>
  champion_training_run_id: string | null
  primary_training_run?: TrainingRunItem
  secondary_training_run?: TrainingRunItem | null
  champion_training_run?: TrainingRunItem | null
  created_at: string
}

export interface TrainingModelRankingItem {
  id: string
  ranking_scope: string
  feature_set_version_id: number | null
  algorithm_family: string | null
  champion_training_run_id: string | null
  ranking_json: Record<string, unknown>
  champion_training_run?: TrainingRunItem | null
  feature_set_version?: FeatureSet | null
  created_at: string
}

export interface CalibrationRunItem {
  id: string
  training_run_id: string
  calibration_method: string
  status: string
  metrics_before_json: Record<string, unknown>
  metrics_after_json: Record<string, unknown>
  artifact_uri: string | null
  training_run?: TrainingRunItem
  created_at: string
}

export interface ModelRegistryItem {
  id: string
  training_run_id: string
  model_name: string
  model_version: string
  stage: string
  is_active: boolean
  storage_uri: string
  signature_json: Record<string, unknown> | null
  training_metrics: Record<string, unknown> | null
  benchmark_metrics: Record<string, unknown> | null
  created_at: string
}

export interface BacktestRunItem {
  id: string
  feature_set_version_id: number
  feature_set_version?: FeatureSet
  feature_build_run_id: string
  feature_build_run?: FeatureBuildRun
  run_scope: string
  window_strategy: string
  config: Record<string, unknown>
  status: string
  aggregate_metrics: Record<string, unknown> | null
  benchmark_comparison: Record<string, unknown> | null
  started_at: string
  finished_at: string | null
  summary?: Record<string, unknown>
  sample_predictions?: BacktestPredictionItem[]
  latest_improvement_event?: ImprovementEventItem | null
  report?: RunReportItem | null
}

export interface BacktestWindowItem {
  id: number
  backtest_run_id: string
  window_index: number
  train_start_ts: string | null
  train_end_ts: string | null
  test_start_ts: string
  test_end_ts: string
  train_draw_count: number
  test_draw_count: number
  metrics: Record<string, unknown> | null
  benchmark_metrics: Record<string, unknown> | null
}

export interface BacktestPredictionItem {
  id: number
  backtest_run_id: string
  backtest_window_id: number
  draw_id: number
  number: number
  score: number
  rank: number
  in_shortlist: boolean
  is_hit: boolean
  target_value: number
  benchmark_score: number | null
  prediction_meta: Record<string, unknown> | null
}

export interface ImprovementEventItem {
  id: string
  previous_run_id: string | null
  current_run_id: string
  event_type: string
  significance: string
  summary_json: Record<string, unknown>
  created_at: string
}

export interface RunComparisonItem {
  id: string
  comparison_name: string
  comparison_scope: string
  primary_run_id: string
  secondary_run_id: string | null
  comparison_json: Record<string, unknown>
  primary_run?: BacktestRunItem
  secondary_run?: BacktestRunItem | null
  created_at: string
}

export interface RunReportItem {
  id: string
  run_type: string
  run_id: string
  report_kind: string
  summary_json: Record<string, unknown>
  llm_summary_json: Record<string, unknown> | null
  created_at: string
}

export interface ImprovementDashboardResponse {
  total_backtest_runs: number
  latest_run_summary: Record<string, unknown> | null
  best_historical_run_summary: Record<string, unknown> | null
  latest_improvement_event: ImprovementEventItem | null
  classification_counts: Record<string, number>
  trend_last_runs: Array<Record<string, unknown>>
  latest_health_flags: string[]
  recent_snapshots: Array<Record<string, unknown>>
}

export interface CandidateListItem {
  model_registry_id: string
  model_name: string
  model_version: string
  latest_backtest_run_id: string | null
  latest_classification: string | null
  evaluation_status: string | null
  governance_score: number | null
  promotable_score: number | null
  confidence_score: number | null
  decision_hint: string | null
  health_flags: string[]
}

export interface CandidateEvaluationItem {
  id: string
  model_registry_id: string
  latest_backtest_run_id: string | null
  latest_improvement_event_id: string | null
  evaluation_status: string
  governance_score: number | null
  promotable_score: number | null
  stability_score: number | null
  benchmark_score: number | null
  confidence_score: number | null
  decision_hint: string | null
  decision_reason: string | null
  gates_json: Record<string, unknown> | null
  summary_json: Record<string, unknown> | null
  evaluated_at: string
}

export interface CandidateDetailResponse {
  model_registry: ModelRegistryItem
  training_run: TrainingRunItem | null
  latest_backtest: BacktestRunItem | null
  latest_improvement_event: ImprovementEventItem | null
  latest_report: RunReportItem | null
  candidate_evaluation: CandidateEvaluationItem | null
  gates_json: Record<string, unknown> | null
  summary_json: Record<string, unknown> | null
  health_flags: string[]
}

export interface GovernanceSettingsResponse {
  settings: Record<string, number | string | boolean | null>
}

export interface GovernanceActionItem {
  id: string
  action_type: string
  model_registry_id: string
  candidate_evaluation_id: string | null
  performed_by: number | null
  reason: string | null
  before_json: Record<string, unknown> | null
  after_json: Record<string, unknown> | null
  created_at: string
  model_registry?: ModelRegistryItem
  candidate_evaluation?: CandidateEvaluationItem | null
}

export interface ActiveModelRegistryItem {
  id: string
  model_registry_id: string
  activated_at: string
  deactivated_at: string | null
  activation_reason: string
  deactivation_reason: string | null
  state: string
  baseline_metrics_json: Record<string, unknown> | null
  model_registry?: ModelRegistryItem
}

export interface PromoteActiveModelResponse {
  active_model: ActiveModelRegistryItem
  candidate_evaluation: CandidateEvaluationItem
  promotion: {
    forced: boolean
    reason: string | null
  }
}

export interface ShadowRunItem {
  id: string
  model_registry_id: string
  active_model_registry_id: string | null
  source_backtest_run_id: string | null
  status: string
  shadow_start_ts: string
  shadow_end_ts: string | null
  observations_count: number
  performance_summary_json: Record<string, unknown> | null
  benchmark_comparison_json: Record<string, unknown> | null
  decision_hint: string | null
  model_registry?: ModelRegistryItem
  active_model_registry?: ActiveModelRegistryItem | null
  source_backtest_run?: BacktestRunItem | null
}

export interface ShadowObservationItem {
  id: string
  shadow_run_id: string
  observed_draw_id: number | null
  observed_at: string
  active_payload_json: Record<string, unknown>
  candidate_payload_json: Record<string, unknown>
  comparison_json: Record<string, unknown> | null
}

export interface ApprovalRequestItem {
  id: string
  model_registry_id: string
  candidate_evaluation_id: string | null
  request_type: string
  status: string
  requested_at: string
  expires_at: string | null
  requested_by: number | null
  decided_by: number | null
  decided_at: string | null
  decision_reason: string | null
  context_json: Record<string, unknown> | null
  model_registry?: ModelRegistryItem
  candidate_evaluation?: CandidateEvaluationItem | null
}

export interface RollbackEventItem {
  id: string
  from_model_registry_id: string
  to_model_registry_id: string
  active_model_registry_id: string | null
  trigger_type: string
  observed_degradation_json: Record<string, unknown> | null
  rollback_reason: string
  executed_at: string
  from_model?: ModelRegistryItem
  to_model?: ModelRegistryItem
}

export interface ActiveMonitorEventItem {
  id: string
  active_model_registry_id: string
  monitor_type: string
  severity: string
  summary_json: Record<string, unknown>
  status: string
  observed_at: string
  active_model_registry?: ActiveModelRegistryItem
}

export interface ActiveMonitoringResponse {
  active_model: ActiveModelRegistryItem | null
  latest_monitor_event: ActiveMonitorEventItem | null
  monitor_health_summary: Record<string, unknown>
  recent_related_snapshots: Array<Record<string, unknown>>
}

export interface SystemModeResponse {
  active_mode: string
  description: string | null
  flags: {
    auto_open_approval_request: boolean
    auto_promote_when_ready: boolean
    require_approval_for_promotion: boolean
  }
}

export interface PolicyGroupResponse {
  group: string
  policies: Record<string, number | string | boolean | null>
}

export interface PoliciesResponse {
  policies: Record<string, Record<string, number | string | boolean | null>>
}

export interface PromotionWorkflowEventItem {
  id: string
  model_registry_id: string
  candidate_evaluation_id: string | null
  approval_request_id: string | null
  shadow_run_id: string | null
  event_type: string
  from_state: string | null
  to_state: string | null
  event_reason: string | null
  payload_json: Record<string, unknown> | null
  created_at: string
}

export interface PromotionWorkflowResponse {
  events: PromotionWorkflowEventItem[]
  system_mode: SystemModeResponse
}

export interface DriftAlertItem {
  id: string
  active_model_registry_id: string
  alert_level: string
  alert_type: string
  observed_metrics_json: Record<string, unknown>
  baseline_metrics_json: Record<string, unknown>
  delta_json: Record<string, unknown>
  recommendation_json: Record<string, unknown> | null
  status: string
  created_at: string
  active_model_registry?: ActiveModelRegistryItem
}

export interface OrchestrationRunItem {
  id: string
  orchestration_type: string
  status: string
  started_at: string
  finished_at: string | null
  triggered_by: string
  trigger_context_json: Record<string, unknown> | null
  summary_json: Record<string, unknown> | null
  error_summary: string | null
  steps?: OrchestrationStepItem[]
  auto_actions?: AutoActionEventItem[]
}

export interface OrchestrationStepItem {
  id: string
  orchestration_run_id: string
  step_key: string
  status: string
  started_at: string
  finished_at: string | null
  payload_json: Record<string, unknown> | null
  result_json: Record<string, unknown> | null
  error_message: string | null
}

export interface ScheduledJobItem {
  id: string
  job_key: string
  title: string
  description: string | null
  schedule_expression: string
  is_enabled: boolean
  last_run_at: string | null
  next_run_at: string | null
  last_status: string | null
  last_summary_json: Record<string, unknown> | null
}

export interface AutoActionEventItem {
  id: string
  action_type: string
  model_registry_id: string | null
  candidate_evaluation_id: string | null
  approval_request_id: string | null
  orchestration_run_id: string | null
  action_status: string
  reason: string | null
  context_json: Record<string, unknown> | null
  created_at: string
}

export interface HousekeepingRunItem {
  id: string
  run_type: string
  status: string
  summary_json: Record<string, unknown> | null
  started_at: string
  finished_at: string | null
}

export interface OrchestrationStatusResponse {
  system_mode: SystemModeResponse
  enabled_jobs: ScheduledJobItem[]
  latest_orchestration_run: OrchestrationRunItem | null
  latest_auto_actions: AutoActionEventItem[]
  active_model: ActiveModelRegistryItem | null
  latest_drift_alert: DriftAlertItem | null
  latest_source_sync_run?: SourceSyncRunItem | null
}

const API_BASE_URL = import.meta.env.VITE_API_BASE_URL ?? 'http://localhost:8080/api'

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    ...init,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(init?.headers ?? {}),
    },
  })

  if (!response.ok) {
    throw new Error(`API request failed: ${response.status}`)
  }

  return response.json() as Promise<T>
}

export function fetchHealth(): Promise<HealthResponse> {
  return request<HealthResponse>('/health')
}

export function fetchDependencyHealth(): Promise<DependencyResponse> {
  return request<DependencyResponse>('/health/dependencies')
}

export function fetchDraws(): Promise<PaginatedDrawsResponse> {
  return request<PaginatedDrawsResponse>('/draws')
}

export function fetchDrawAnalyticsSummary(): Promise<DrawAnalyticsSummaryResponse> {
  return request<DrawAnalyticsSummaryResponse>('/draws/analytics/summary')
}

export function fetchDraw(id: number | string): Promise<DrawDetailItem> {
  return request<DrawDetailItem>(`/draws/${id}`)
}

export function fetchDataSources(): Promise<{ data: DataSourceItem[] }> {
  return request<{ data: DataSourceItem[] }>('/data-sources')
}

export function fetchDataSource(id: number): Promise<{ data: { source: DataSourceItem; latest_health: DataSourceHealthCheckItem | null; latest_checkpoint: SourceSyncCheckpointItem | null; latest_sync: SourceSyncRunItem | null } }> {
  return request<{ data: { source: DataSourceItem; latest_health: DataSourceHealthCheckItem | null; latest_checkpoint: SourceSyncCheckpointItem | null; latest_sync: SourceSyncRunItem | null; parser_status: DataSourceParserStatus | null } }>(`/data-sources/${id}`)
}

export function runDataSourceHealthCheck(id: number): Promise<{ status: string; data: DataSourceHealthCheckItem }> {
  return request<{ status: string; data: DataSourceHealthCheckItem }>(`/data-sources/${id}/health-check`, {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function probeJsonDataSource(id: number): Promise<{ status: string; data: JsonProbeResponse }> {
  return request<{ status: string; data: JsonProbeResponse }>(`/data-sources/${id}/probe-json`, {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function fetchDataSourceParserStatus(id: number): Promise<{ data: DataSourceParserStatus }> {
  return request<{ data: DataSourceParserStatus }>(`/data-sources/${id}/parser-status`)
}

export function fetchSourceSyncRuns(): Promise<PaginatedResponse<SourceSyncRunItem>> {
  return request<PaginatedResponse<SourceSyncRunItem>>('/source-sync-runs')
}

export function createIncrementalSync(payload: { data_source_id: number; force?: boolean }): Promise<{ status: string; run: SourceSyncRunItem; summary: Record<string, unknown> }> {
  return request<{ status: string; run: SourceSyncRunItem; summary: Record<string, unknown> }>('/source-sync-runs/incremental', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function createBackfillSync(payload: { data_source_id: number; start_ts: string; end_ts: string }): Promise<{ status: string; run: SourceSyncRunItem; summary: Record<string, unknown> }> {
  return request<{ status: string; run: SourceSyncRunItem; summary: Record<string, unknown> }>('/source-sync-runs/backfill', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function createGapBackfillSync(payload: { data_source_id: number; gap_report_id?: string | null; start_ts?: string | null; end_ts?: string | null }): Promise<{ status: string; run: SourceSyncRunItem; summary: Record<string, unknown> }> {
  return request<{ status: string; run: SourceSyncRunItem; summary: Record<string, unknown> }>('/source-sync-runs/gap-backfill', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function discoverProgressivi(payload: { data_source_id: number; date: string }): Promise<{ status: string; data: ProgressiviDiscoveryResponse }> {
  return request<{ status: string; data: ProgressiviDiscoveryResponse }>('/source-sync-runs/discover-progressivi', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchDataQualityIssues(): Promise<PaginatedResponse<DataQualityIssueItem>> {
  return request<PaginatedResponse<DataQualityIssueItem>>('/data-quality/issues')
}

export function fetchDataQualityIssue(id: string): Promise<{ data: DataQualityIssueItem }> {
  return request<{ data: DataQualityIssueItem }>(`/data-quality/issues/${id}`)
}

export function fetchDataQualitySummary(): Promise<{ data: DataQualitySummaryResponse }> {
  return request<{ data: DataQualitySummaryResponse }>('/data-quality/summary')
}

export function fetchDataQualityGaps(): Promise<PaginatedResponse<SourceGapReportItem>> {
  return request<PaginatedResponse<SourceGapReportItem>>('/data-quality/gaps')
}

export function fetchFeatureSets(): Promise<PaginatedResponse<FeatureSet>> {
  return request<PaginatedResponse<FeatureSet>>('/feature-sets')
}

export function createDefaultFeatureSet(): Promise<FeatureSet> {
  return request<FeatureSet>('/feature-sets', {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function createAdvancedDefaultFeatureSet(): Promise<FeatureSet> {
  return request<FeatureSet>('/feature-sets/advanced-default', {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function fetchFeatureBuildRuns(): Promise<PaginatedResponse<FeatureBuildRun>> {
  return request<PaginatedResponse<FeatureBuildRun>>('/feature-build-runs')
}

export function createFeatureBuildRun(featureSetVersionId: number): Promise<FeatureBuildRun> {
  return request<FeatureBuildRun>('/feature-build-runs', {
    method: 'POST',
    body: JSON.stringify({
      feature_set_version_id: featureSetVersionId,
      meta: { origin: 'frontend' },
    }),
  })
}

export function fetchFeatureBuildRun(id: string): Promise<FeatureBuildRun> {
  return request<FeatureBuildRun>(`/feature-build-runs/${id}`)
}

export function fetchFeatureBuildValues(id: string): Promise<PaginatedResponse<FeatureValueItem>> {
  return request<PaginatedResponse<FeatureValueItem>>(`/feature-build-runs/${id}/values`)
}

export function createFeatureUsefulnessRun(payload: {
  feature_set_version_id: number
  source_training_run_id?: string | null
  source_backtest_run_id?: string | null
  method?: string | null
}): Promise<FeatureUsefulnessRun> {
  return request<FeatureUsefulnessRun>('/feature-usefulness-runs', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchFeatureUsefulnessRuns(): Promise<PaginatedResponse<FeatureUsefulnessRun>> {
  return request<PaginatedResponse<FeatureUsefulnessRun>>('/feature-usefulness-runs')
}

export function fetchFeatureUsefulnessRun(id: string): Promise<FeatureUsefulnessRun> {
  return request<FeatureUsefulnessRun>(`/feature-usefulness-runs/${id}`)
}

export function createFeatureSetComparison(payload: {
  primary_feature_set_version_id: number
  secondary_feature_set_version_id: number
  comparison_scope?: string
}): Promise<FeatureSetComparison> {
  return request<FeatureSetComparison>('/feature-set-comparisons', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchFeatureSetComparison(id: string): Promise<FeatureSetComparison> {
  return request<FeatureSetComparison>(`/feature-set-comparisons/${id}`)
}

export function fetchBenchmarks(): Promise<PaginatedResponse<BenchmarkItem>> {
  return request<PaginatedResponse<BenchmarkItem>>('/benchmarks')
}

export function seedDefaultBenchmarks(): Promise<{ status: string; benchmarks: BenchmarkItem[] }> {
  return request<{ status: string; benchmarks: BenchmarkItem[] }>('/benchmarks/seed-defaults', {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function fetchTrainingRuns(): Promise<PaginatedResponse<TrainingRunItem>> {
  return request<PaginatedResponse<TrainingRunItem>>('/training-runs')
}

export function createTrainingRun(featureBuildRunId: string): Promise<TrainingRunItem> {
  return request<TrainingRunItem>('/training-runs', {
    method: 'POST',
    body: JSON.stringify({
      feature_build_run_id: featureBuildRunId,
      meta: { origin: 'frontend' },
    }),
  })
}

export function createMultiModelTrainingRun(payload: {
  feature_build_run_id: string
  algorithms: string[]
  calibration_enabled?: boolean
  calibration_method?: string | null
  training_config?: Record<string, unknown>
}): Promise<{ runs: TrainingRunItem[]; ranking: TrainingModelRankingItem }> {
  return request<{ runs: TrainingRunItem[]; ranking: TrainingModelRankingItem }>('/training-runs/multimodel', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchTrainingRun(id: string): Promise<TrainingRunItem> {
  return request<TrainingRunItem>(`/training-runs/${id}`)
}

export function createTrainingComparison(payload: {
  primary_training_run_id: string
  secondary_training_run_id?: string | null
  comparison_scope: string
}): Promise<TrainingModelComparisonItem> {
  return request<TrainingModelComparisonItem>('/training-comparisons', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchTrainingComparison(id: string): Promise<TrainingModelComparisonItem> {
  return request<TrainingModelComparisonItem>(`/training-comparisons/${id}`)
}

export function fetchTrainingRankings(): Promise<PaginatedResponse<TrainingModelRankingItem>> {
  return request<PaginatedResponse<TrainingModelRankingItem>>('/training-rankings')
}

export function fetchTrainingRanking(id: string): Promise<TrainingModelRankingItem> {
  return request<TrainingModelRankingItem>(`/training-rankings/${id}`)
}

export function createCalibrationRun(payload: {
  training_run_id: string
  calibration_method: string
}): Promise<CalibrationRunItem> {
  return request<CalibrationRunItem>('/calibration-runs', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchCalibrationRun(id: string): Promise<CalibrationRunItem> {
  return request<CalibrationRunItem>(`/calibration-runs/${id}`)
}

export function fetchModels(): Promise<PaginatedResponse<ModelRegistryItem>> {
  return request<PaginatedResponse<ModelRegistryItem>>('/models')
}

export function fetchModel(id: string): Promise<ModelRegistryItem> {
  return request<ModelRegistryItem>(`/models/${id}`)
}

export function fetchBacktestRuns(): Promise<PaginatedResponse<BacktestRunItem>> {
  return request<PaginatedResponse<BacktestRunItem>>('/backtest-runs')
}

export function createBacktestRun(featureBuildRunId: string, backtestConfig?: Record<string, unknown>): Promise<BacktestRunItem> {
  return request<BacktestRunItem>('/backtest-runs', {
    method: 'POST',
    body: JSON.stringify({
      feature_build_run_id: featureBuildRunId,
      backtest_config: backtestConfig ?? {
        minimum_train_draws: 1,
        test_draws_per_window: 1,
        step_draws: 1,
        window_strategy: 'expanding',
      },
      meta: { origin: 'frontend' },
    }),
  })
}

export function fetchBacktestRun(id: string): Promise<BacktestRunItem> {
  return request<BacktestRunItem>(`/backtest-runs/${id}`)
}

export function fetchBacktestWindows(id: string): Promise<PaginatedResponse<BacktestWindowItem>> {
  return request<PaginatedResponse<BacktestWindowItem>>(`/backtest-runs/${id}/windows`)
}

export function fetchBacktestPredictions(id: string): Promise<PaginatedResponse<BacktestPredictionItem>> {
  return request<PaginatedResponse<BacktestPredictionItem>>(`/backtest-runs/${id}/predictions`)
}

export function fetchImprovementDashboard(): Promise<ImprovementDashboardResponse> {
  return request<ImprovementDashboardResponse>('/improvement-dashboard')
}

export function fetchImprovementEvents(): Promise<PaginatedResponse<ImprovementEventItem>> {
  return request<PaginatedResponse<ImprovementEventItem>>('/improvement-events')
}

export function createRunComparison(primaryRunId: string, secondaryRunId?: string | null, comparisonScope = 'previous_comparable'): Promise<RunComparisonItem> {
  return request<RunComparisonItem>('/run-comparisons', {
    method: 'POST',
    body: JSON.stringify({
      primary_run_id: primaryRunId,
      secondary_run_id: secondaryRunId ?? null,
      comparison_scope: comparisonScope,
    }),
  })
}

export function fetchRunComparison(id: string): Promise<RunComparisonItem> {
  return request<RunComparisonItem>(`/run-comparisons/${id}`)
}

export function fetchRunReport(id: string): Promise<RunReportItem> {
  return request<RunReportItem>(`/run-reports/${id}`)
}

export function fetchBacktestRunReport(id: string): Promise<RunReportItem> {
  return request<RunReportItem>(`/backtest-runs/${id}/report`)
}

export function fetchCandidates(): Promise<PaginatedResponse<CandidateListItem>> {
  return request<PaginatedResponse<CandidateListItem>>('/candidates')
}

export function fetchCandidate(id: string): Promise<CandidateDetailResponse> {
  return request<CandidateDetailResponse>(`/candidates/${id}`)
}

export function evaluateCandidate(id: string): Promise<CandidateEvaluationItem> {
  return request<CandidateEvaluationItem>(`/candidates/${id}/evaluate`, {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function fetchGovernanceSettings(): Promise<GovernanceSettingsResponse> {
  return request<GovernanceSettingsResponse>('/governance/settings')
}

export function updateGovernanceSettings(settings: Record<string, unknown>): Promise<GovernanceSettingsResponse> {
  return request<GovernanceSettingsResponse>('/governance/settings', {
    method: 'PUT',
    body: JSON.stringify({ settings }),
  })
}

export function fetchGovernanceActions(): Promise<PaginatedResponse<GovernanceActionItem>> {
  return request<PaginatedResponse<GovernanceActionItem>>('/governance/actions')
}

export function fetchActiveModel(): Promise<ActiveModelRegistryItem | null> {
  return request<ActiveModelRegistryItem | null>('/active-model')
}

export function fetchActiveModelHistory(): Promise<PaginatedResponse<ActiveModelRegistryItem>> {
  return request<PaginatedResponse<ActiveModelRegistryItem>>('/active-model/history')
}

export function promoteActiveModel(payload: {
  model_registry_id: string
  force?: boolean
  reason?: string | null
}): Promise<PromoteActiveModelResponse> {
  return request<PromoteActiveModelResponse>('/active-model/promote', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchShadowRuns(): Promise<PaginatedResponse<ShadowRunItem>> {
  return request<PaginatedResponse<ShadowRunItem>>('/shadow-runs')
}

export function createShadowRun(payload: {
  model_registry_id: string
  source_backtest_run_id?: string | null
  reason?: string | null
}): Promise<ShadowRunItem> {
  return request<ShadowRunItem>('/shadow-runs', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchShadowRun(id: string): Promise<ShadowRunItem> {
  return request<ShadowRunItem>(`/shadow-runs/${id}`)
}

export function recordShadowObservation(id: string, payload: {
  observed_draw_id?: number | null
  active_payload_json: Record<string, unknown>
  candidate_payload_json: Record<string, unknown>
  comparison_json?: Record<string, unknown> | null
}): Promise<ShadowRunItem> {
  return request<ShadowRunItem>(`/shadow-runs/${id}/observe`, {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchShadowObservations(id: string): Promise<PaginatedResponse<ShadowObservationItem>> {
  return request<PaginatedResponse<ShadowObservationItem>>(`/shadow-runs/${id}/observations`)
}

export function fetchApprovalRequests(): Promise<PaginatedResponse<ApprovalRequestItem>> {
  return request<PaginatedResponse<ApprovalRequestItem>>('/approval-requests')
}

export function createApprovalRequest(payload: {
  model_registry_id: string
  candidate_evaluation_id?: string | null
  request_type: string
  context_json?: Record<string, unknown> | null
}): Promise<ApprovalRequestItem> {
  return request<ApprovalRequestItem>('/approval-requests', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchApprovalRequest(id: string): Promise<ApprovalRequestItem> {
  return request<ApprovalRequestItem>(`/approval-requests/${id}`)
}

export function approveApprovalRequest(id: string, payload: {
  reason?: string | null
  promote_now?: boolean
}): Promise<{ approval_request: ApprovalRequestItem; promotion: PromoteActiveModelResponse | null }> {
  return request<{ approval_request: ApprovalRequestItem; promotion: PromoteActiveModelResponse | null }>(`/approval-requests/${id}/approve`, {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function rejectApprovalRequest(id: string, payload: {
  reason: string
}): Promise<ApprovalRequestItem> {
  return request<ApprovalRequestItem>(`/approval-requests/${id}/reject`, {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchRollbackEvents(): Promise<PaginatedResponse<RollbackEventItem>> {
  return request<PaginatedResponse<RollbackEventItem>>('/rollback-events')
}

export function createRollback(payload: {
  target_model_registry_id?: string | null
  reason: string
}): Promise<{ rollback_event: RollbackEventItem; active_model: ActiveModelRegistryItem }> {
  return request<{ rollback_event: RollbackEventItem; active_model: ActiveModelRegistryItem }>('/rollback', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function fetchActiveMonitoring(): Promise<ActiveMonitoringResponse> {
  return request<ActiveMonitoringResponse>('/active-monitoring')
}

export function fetchActiveMonitoringEvents(): Promise<PaginatedResponse<ActiveMonitorEventItem>> {
  return request<PaginatedResponse<ActiveMonitorEventItem>>('/active-monitoring/events')
}

export function fetchSystemMode(): Promise<SystemModeResponse> {
  return request<SystemModeResponse>('/system/mode')
}

export function updateSystemMode(modeName: 'auto' | 'governed'): Promise<SystemModeResponse> {
  return request<SystemModeResponse>('/system/mode', {
    method: 'PUT',
    body: JSON.stringify({ mode_name: modeName }),
  })
}

export function fetchPolicies(): Promise<PoliciesResponse> {
  return request<PoliciesResponse>('/policies')
}

export function fetchPolicyGroup(group: string): Promise<PolicyGroupResponse> {
  return request<PolicyGroupResponse>(`/policies/${group}`)
}

export function updatePolicies(updates: Array<{
  policy_group: string
  policy_key: string
  policy_value: unknown
  description?: string | null
}>): Promise<PoliciesResponse> {
  return request<PoliciesResponse>('/policies', {
    method: 'PUT',
    body: JSON.stringify({ updates }),
  })
}

export function fetchPromotionWorkflow(id: string): Promise<PromotionWorkflowResponse> {
  return request<PromotionWorkflowResponse>(`/promotion-workflow/${id}`)
}

export function fetchDriftAlerts(): Promise<PaginatedResponse<DriftAlertItem>> {
  return request<PaginatedResponse<DriftAlertItem>>('/drift-alerts')
}

export function fetchDriftAlert(id: string): Promise<DriftAlertItem> {
  return request<DriftAlertItem>(`/drift-alerts/${id}`)
}

export function analyzeActiveDrift(): Promise<{ active_model: ActiveModelRegistryItem | null; drift_alert: DriftAlertItem }> {
  return request<{ active_model: ActiveModelRegistryItem | null; drift_alert: DriftAlertItem }>('/drift-alerts/analyze-active', {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function fetchOrchestrationStatus(): Promise<OrchestrationStatusResponse> {
  return request<OrchestrationStatusResponse>('/orchestration/status')
}

export function fetchOrchestrationRuns(): Promise<PaginatedResponse<OrchestrationRunItem>> {
  return request<PaginatedResponse<OrchestrationRunItem>>('/orchestration/runs')
}

export function fetchOrchestrationRun(id: string): Promise<OrchestrationRunItem> {
  return request<OrchestrationRunItem>(`/orchestration/runs/${id}`)
}

export function runOrchestrationCycle(): Promise<{
  run: OrchestrationRunItem
  steps: OrchestrationStepItem[]
  auto_actions: AutoActionEventItem[]
  summary: Record<string, unknown>
  errors: Record<string, unknown>
}> {
  return request('/orchestration/run-cycle', {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function fetchScheduledJobs(): Promise<{ data: ScheduledJobItem[] }> {
  return request<{ data: ScheduledJobItem[] }>('/scheduled-jobs')
}

export function updateScheduledJob(jobKey: string, payload: {
  is_enabled: boolean
  schedule_expression?: string | null
  title?: string | null
  description?: string | null
}): Promise<ScheduledJobItem> {
  return request<ScheduledJobItem>(`/scheduled-jobs/${jobKey}`, {
    method: 'PUT',
    body: JSON.stringify(payload),
  })
}

export function runScheduledJobNow(jobKey: string): Promise<{ job: ScheduledJobItem; result: Record<string, unknown> }> {
  return request<{ job: ScheduledJobItem; result: Record<string, unknown> }>(`/scheduled-jobs/${jobKey}/run-now`, {
    method: 'POST',
    body: JSON.stringify({}),
  })
}

export function fetchAutoActions(): Promise<PaginatedResponse<AutoActionEventItem>> {
  return request<PaginatedResponse<AutoActionEventItem>>('/auto-actions')
}

export function fetchHousekeepingRuns(): Promise<PaginatedResponse<HousekeepingRunItem>> {
  return request<PaginatedResponse<HousekeepingRunItem>>('/housekeeping/runs')
}

export function runHousekeepingNow(): Promise<{ housekeeping_run: HousekeepingRunItem; summary: Record<string, unknown> }> {
  return request<{ housekeeping_run: HousekeepingRunItem; summary: Record<string, unknown> }>('/housekeeping/run-now', {
    method: 'POST',
    body: JSON.stringify({}),
  })
}
