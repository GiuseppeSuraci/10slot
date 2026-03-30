<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import BacktestSummaryCard from '../components/BacktestSummaryCard.vue'
import BacktestWindowTable from '../components/BacktestWindowTable.vue'
import { fetchBacktestPredictions, fetchBacktestRun, fetchBacktestWindows, type BacktestPredictionItem, type BacktestRunItem, type BacktestWindowItem } from '../../../services/api'

const route = useRoute()
const loading = ref(false)
const error = ref<string | null>(null)
const run = ref<BacktestRunItem | null>(null)
const windows = ref<BacktestWindowItem[]>([])
const predictions = ref<BacktestPredictionItem[]>([])

const warnings = computed(() => {
  const value = run.value?.benchmark_comparison?.warnings
  return Array.isArray(value) ? value : []
})

function aggregateValue(key: string): string {
  const value = run.value?.aggregate_metrics?.[key] as unknown
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}

function aggregateCount(key: string): number | string {
  const value = run.value?.aggregate_metrics?.[key] as unknown
  return typeof value === 'number' ? value : 'n/d'
}

async function loadDetail() {
  loading.value = true
  error.value = null
  try {
    const id = route.params.id as string
    const [runResponse, windowsResponse, predictionsResponse] = await Promise.all([
      fetchBacktestRun(id),
      fetchBacktestWindows(id),
      fetchBacktestPredictions(id),
    ])
    run.value = runResponse
    windows.value = windowsResponse.data
    predictions.value = predictionsResponse.data.slice(0, 20)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

onMounted(loadDetail)
</script>

<template>
  <div class="detail-page">
    <section class="hero-card">
      <div>
        <h2>Backtest Run Detail</h2>
        <p>Configurazione run, metriche aggregate, finestre walk-forward e sample predictions.</p>
      </div>
      <span class="status-pill">{{ run?.status ?? 'loading' }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <BacktestSummaryCard title="Strategy" :value="run?.window_strategy ?? 'n/d'" hint="Walk-forward mode" />
      <BacktestSummaryCard title="Windows" :value="aggregateCount('total_windows')" hint="Finestre generate" />
      <BacktestSummaryCard title="Avg Top 10" :value="aggregateValue('avg_hit_rate_top_10')" hint="Hit rate medio top 10" />
      <BacktestSummaryCard title="Avg Top 20" :value="aggregateValue('avg_hit_rate_top_20')" hint="Hit rate medio top 20" />
      <BacktestSummaryCard title="Predictions" :value="aggregateCount('total_predictions')" hint="Righe prediction-level" />
      <BacktestSummaryCard title="Feature Build" :value="run?.feature_build_run_id.slice(0, 8) ?? 'n/d'" hint="Origine dataset" />
    </section>

    <section class="panel">
      <h3>Config</h3>
      <pre>{{ JSON.stringify(run?.config ?? {}, null, 2) }}</pre>
    </section>

    <section class="panel">
      <h3>Aggregate Metrics</h3>
      <pre>{{ JSON.stringify(run?.aggregate_metrics ?? {}, null, 2) }}</pre>
    </section>

    <section class="panel">
      <h3>Benchmark Comparison</h3>
      <pre>{{ JSON.stringify(run?.benchmark_comparison ?? {}, null, 2) }}</pre>
    </section>

    <section class="panel">
      <h3>Windows</h3>
      <BacktestWindowTable :windows="windows" />
    </section>

    <section class="panel">
      <h3>Sample Predictions</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Draw</th>
              <th>Number</th>
              <th>Rank</th>
              <th>Score</th>
              <th>Hit</th>
              <th>Benchmark</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="prediction in predictions" :key="prediction.id">
              <td>{{ prediction.draw_id }}</td>
              <td>{{ prediction.number }}</td>
              <td>{{ prediction.rank }}</td>
              <td>{{ prediction.score.toFixed(4) }}</td>
              <td>{{ prediction.is_hit ? 'yes' : 'no' }}</td>
              <td>{{ prediction.benchmark_score !== null ? prediction.benchmark_score.toFixed(4) : 'n/d' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="panel">
      <h3>Warnings</h3>
      <ul v-if="warnings.length > 0">
        <li v-for="warning in warnings" :key="warning">{{ warning }}</li>
      </ul>
      <p v-else class="muted-text">Nessun warning registrato.</p>
    </section>
  </div>
</template>

<style scoped>
.detail-page {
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
.panel h3 {
  margin: 0;
}

.hero-card p,
.muted-text {
  color: var(--muted);
}

.summary-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
}

.status-pill {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--primary-soft);
  color: var(--primary);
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

.table-wrap {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  text-align: left;
  padding: 12px 8px;
  border-bottom: 1px solid var(--border);
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}

@media (max-width: 900px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }

  table {
    min-width: 720px;
  }
}
</style>
