<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import ClassificationBadge from '../components/ClassificationBadge.vue'
import HealthFlagsPanel from '../components/HealthFlagsPanel.vue'
import ImprovementSummaryCard from '../components/ImprovementSummaryCard.vue'
import RunComparisonTable from '../components/RunComparisonTable.vue'
import { createRunComparison, fetchImprovementDashboard, fetchImprovementEvents, type ImprovementDashboardResponse, type ImprovementEventItem } from '../../../services/api'

const router = useRouter()
const loading = ref(false)
const comparing = ref(false)
const error = ref<string | null>(null)
const dashboard = ref<ImprovementDashboardResponse | null>(null)
const events = ref<ImprovementEventItem[]>([])

const latestRun = computed(() => dashboard.value?.latest_run_summary ?? null)
const bestRun = computed(() => dashboard.value?.best_historical_run_summary ?? null)
const latestClassification = computed(() => {
  const value = latestRun.value?.classification
  return typeof value === 'string' ? value : 'n/d'
})

function top20Value(source: Record<string, unknown> | null): string {
  const aggregateMetrics = source?.aggregate_metrics as Record<string, unknown> | undefined
  const value = aggregateMetrics?.avg_hit_rate_top_20
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}

async function loadData() {
  loading.value = true
  error.value = null
  try {
    const [dashboardResponse, eventsResponse] = await Promise.all([
      fetchImprovementDashboard(),
      fetchImprovementEvents(),
    ])
    dashboard.value = dashboardResponse
    events.value = eventsResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleCompareLatestRun() {
  const latestRunId = typeof latestRun.value?.id === 'string' ? latestRun.value.id : null
  if (!latestRunId) return

  comparing.value = true
  error.value = null
  try {
    const comparison = await createRunComparison(latestRunId)
    await router.push(`/run-comparisons/${comparison.id}`)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    comparing.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="improvement-page">
    <section class="hero-card">
      <div>
        <h2>Improvement Dashboard</h2>
        <p>Confronto run-to-run, classificazione improvement e report tecnici dei backtest più recenti.</p>
      </div>
      <button class="primary-button" :disabled="comparing || !latestRun" @click="handleCompareLatestRun">
        {{ comparing ? 'Confronto...' : 'Confronta ultimo run' }}
      </button>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <ImprovementSummaryCard title="Backtest Runs" :value="dashboard?.total_backtest_runs ?? 0" hint="Run storici disponibili" />
      <ImprovementSummaryCard title="Latest Top 20" :value="top20Value(latestRun)" hint="Ultimo avg_hit_rate_top_20" />
      <ImprovementSummaryCard title="Best Historical Top 20" :value="top20Value(bestRun)" hint="Miglior run storico" />
      <ImprovementSummaryCard title="Latest Classification" :value="latestClassification" hint="Classificazione run più recente" />
    </section>

    <section class="panel">
      <div class="panel-head">
        <div>
          <h3>Latest Run Snapshot</h3>
          <p>Ultimo run disponibile con quick link al report tecnico.</p>
        </div>
        <ClassificationBadge v-if="latestClassification !== 'n/d'" :value="latestClassification" />
      </div>
      <pre>{{ JSON.stringify(latestRun ?? {}, null, 2) }}</pre>
      <a v-if="typeof latestRun?.report_url === 'string'" :href="latestRun.report_url" target="_blank" rel="noreferrer" class="external-link">Apri report tecnico</a>
    </section>

    <section class="panel">
      <h3>Classification Counts</h3>
      <pre>{{ JSON.stringify(dashboard?.classification_counts ?? {}, null, 2) }}</pre>
    </section>

    <RunComparisonTable :events="events" />

    <section class="panel">
      <h3>Trend Last Runs</h3>
      <pre>{{ JSON.stringify(dashboard?.trend_last_runs ?? [], null, 2) }}</pre>
    </section>

    <HealthFlagsPanel :flags="dashboard?.latest_health_flags ?? []" />
  </div>
</template>

<style scoped>
.improvement-page {
  display: grid;
  gap: 20px;
}

.hero-card,
.panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.hero-card {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.hero-card h2,
.hero-card p,
.panel h3,
.panel p {
  margin: 0;
}

.hero-card p,
.panel p {
  color: var(--muted);
}

.summary-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
}

.primary-button {
  padding: 12px 16px;
  border-radius: 12px;
  border: 0;
  background: var(--primary);
  color: #fff;
  cursor: pointer;
}

.panel-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
  margin-bottom: 16px;
}

pre {
  margin: 0;
  padding: 16px;
  border-radius: 14px;
  background: #f4f7fb;
  overflow-x: auto;
  white-space: pre-wrap;
  word-break: break-word;
}

.external-link {
  margin-top: 14px;
  display: inline-block;
  color: var(--primary);
  font-weight: 600;
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}

@media (max-width: 900px) {
  .hero-card,
  .panel-head {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
