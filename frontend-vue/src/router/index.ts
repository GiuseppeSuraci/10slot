import { createRouter, createWebHistory } from 'vue-router'

import DashboardView from '../modules/dashboard/views/DashboardView.vue'
import DataQualityView from '../modules/draws/views/DataQualityView.vue'
import DataSourcesView from '../modules/draws/views/DataSourcesView.vue'
import DrawDetailView from '../modules/draws/views/DrawDetailView.vue'
import DrawsIndexView from '../modules/draws/views/DrawsIndexView.vue'
import SourceSyncRunsView from '../modules/draws/views/SourceSyncRunsView.vue'
import BacktestRunDetailView from '../modules/backtest-runs/views/BacktestRunDetailView.vue'
import BacktestRunsIndexView from '../modules/backtest-runs/views/BacktestRunsIndexView.vue'
import ActiveModelCenterView from '../modules/candidate-models/views/ActiveModelCenterView.vue'
import ActiveMonitoringView from '../modules/candidate-models/views/ActiveMonitoringView.vue'
import ApprovalRequestsView from '../modules/candidate-models/views/ApprovalRequestsView.vue'
import AutoActionsView from '../modules/candidate-models/views/AutoActionsView.vue'
import CandidateModelDetailView from '../modules/candidate-models/views/CandidateModelDetailView.vue'
import CandidateModelsIndexView from '../modules/candidate-models/views/CandidateModelsIndexView.vue'
import DriftAlertsView from '../modules/candidate-models/views/DriftAlertsView.vue'
import HousekeepingView from '../modules/candidate-models/views/HousekeepingView.vue'
import OrchestrationStatusView from '../modules/candidate-models/views/OrchestrationStatusView.vue'
import PolicyCenterView from '../modules/candidate-models/views/PolicyCenterView.vue'
import PromotionWorkflowView from '../modules/candidate-models/views/PromotionWorkflowView.vue'
import ScheduledJobsView from '../modules/candidate-models/views/ScheduledJobsView.vue'
import ShadowRunDetailView from '../modules/candidate-models/views/ShadowRunDetailView.vue'
import ShadowRunsIndexView from '../modules/candidate-models/views/ShadowRunsIndexView.vue'
import SystemModeView from '../modules/candidate-models/views/SystemModeView.vue'
import FeatureBuildDetailView from '../modules/feature-lab/views/FeatureBuildDetailView.vue'
import FeatureLabIndexView from '../modules/feature-lab/views/FeatureLabIndexView.vue'
import FeatureSetComparisonView from '../modules/feature-lab/views/FeatureSetComparisonView.vue'
import FeatureUsefulnessView from '../modules/feature-lab/views/FeatureUsefulnessView.vue'
import ImprovementDashboardView from '../modules/improvement/views/ImprovementDashboardView.vue'
import RunComparisonView from '../modules/improvement/views/RunComparisonView.vue'
import TrainingRunDetailView from '../modules/training-runs/views/TrainingRunDetailView.vue'
import TrainingComparisonView from '../modules/training-runs/views/TrainingComparisonView.vue'
import TrainingRankingsView from '../modules/training-runs/views/TrainingRankingsView.vue'
import TrainingRunsIndexView from '../modules/training-runs/views/TrainingRunsIndexView.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      name: 'dashboard',
      component: DashboardView,
    },
    {
      path: '/draws',
      name: 'draws',
      component: DrawsIndexView,
    },
    {
      path: '/draws/:id',
      name: 'draw-detail',
      component: DrawDetailView,
    },
    {
      path: '/data-sources',
      name: 'data-sources',
      component: DataSourcesView,
    },
    {
      path: '/source-sync-runs',
      name: 'source-sync-runs',
      component: SourceSyncRunsView,
    },
    {
      path: '/data-quality',
      name: 'data-quality',
      component: DataQualityView,
    },
    {
      path: '/feature-lab',
      name: 'feature-lab',
      component: FeatureLabIndexView,
    },
    {
      path: '/feature-build-runs/:id',
      name: 'feature-build-run-detail',
      component: FeatureBuildDetailView,
    },
    {
      path: '/feature-usefulness',
      name: 'feature-usefulness',
      component: FeatureUsefulnessView,
    },
    {
      path: '/feature-set-comparisons/:id',
      name: 'feature-set-comparison-detail',
      component: FeatureSetComparisonView,
    },
    {
      path: '/training-runs',
      name: 'training-runs',
      component: TrainingRunsIndexView,
    },
    {
      path: '/training-runs/:id',
      name: 'training-run-detail',
      component: TrainingRunDetailView,
    },
    {
      path: '/training-comparisons/:id',
      name: 'training-comparison-detail',
      component: TrainingComparisonView,
    },
    {
      path: '/training-rankings',
      name: 'training-rankings',
      component: TrainingRankingsView,
    },
    {
      path: '/backtest-runs',
      name: 'backtest-runs',
      component: BacktestRunsIndexView,
    },
    {
      path: '/backtest-runs/:id',
      name: 'backtest-run-detail',
      component: BacktestRunDetailView,
    },
    {
      path: '/improvement',
      name: 'improvement-dashboard',
      component: ImprovementDashboardView,
    },
    {
      path: '/candidates',
      name: 'candidate-models',
      component: CandidateModelsIndexView,
    },
    {
      path: '/candidates/:id',
      name: 'candidate-model-detail',
      component: CandidateModelDetailView,
    },
    {
      path: '/active-model-center',
      name: 'active-model-center',
      component: ActiveModelCenterView,
    },
    {
      path: '/shadow-runs',
      name: 'shadow-runs',
      component: ShadowRunsIndexView,
    },
    {
      path: '/shadow-runs/:id',
      name: 'shadow-run-detail',
      component: ShadowRunDetailView,
    },
    {
      path: '/approval-requests',
      name: 'approval-requests',
      component: ApprovalRequestsView,
    },
    {
      path: '/active-monitoring',
      name: 'active-monitoring',
      component: ActiveMonitoringView,
    },
    {
      path: '/system-mode',
      name: 'system-mode',
      component: SystemModeView,
    },
    {
      path: '/policies',
      name: 'policy-center',
      component: PolicyCenterView,
    },
    {
      path: '/promotion-workflow/:id',
      name: 'promotion-workflow-detail',
      component: PromotionWorkflowView,
    },
    {
      path: '/drift-alerts',
      name: 'drift-alerts',
      component: DriftAlertsView,
    },
    {
      path: '/orchestration',
      name: 'orchestration-status',
      component: OrchestrationStatusView,
    },
    {
      path: '/scheduled-jobs',
      name: 'scheduled-jobs',
      component: ScheduledJobsView,
    },
    {
      path: '/auto-actions',
      name: 'auto-actions',
      component: AutoActionsView,
    },
    {
      path: '/housekeeping',
      name: 'housekeeping',
      component: HousekeepingView,
    },
    {
      path: '/run-comparisons/:id',
      name: 'run-comparison-detail',
      component: RunComparisonView,
    },
  ],
})

export default router
