<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import FeatureSummaryCard from '../components/FeatureSummaryCard.vue'
import {
  fetchFeatureBuildRun,
  fetchFeatureBuildValues,
  type FeatureBuildRun,
  type FeatureValueItem,
} from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

const route = useRoute()
const loading = ref(false)
const error = ref<string | null>(null)
const run = ref<FeatureBuildRun | null>(null)
const values = ref<FeatureValueItem[]>([])

const warnings = computed(() => {
  const meta = run.value?.meta
  const warningList = meta?.warnings
  return Array.isArray(warningList) ? warningList : []
})

const schemaSummary = computed(() => {
  const meta = run.value?.meta
  return (meta?.schema_summary as Record<string, unknown> | undefined) ?? {}
})

async function loadDetail() {
  loading.value = true
  error.value = null

  try {
    const runId = route.params.id as string
    const [runResponse, valuesResponse] = await Promise.all([
      fetchFeatureBuildRun(runId),
      fetchFeatureBuildValues(runId),
    ])

    run.value = runResponse
    values.value = valuesResponse.data.slice(0, 20)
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
        <h2>Feature Build Run</h2>
        <p>Dettaglio del run, schema usato e sample rows persistite.</p>
      </div>
      <span class="status-pill">{{ run?.status ?? 'loading' }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <FeatureSummaryCard title="Run ID" :value="run?.id?.slice(0, 12) ?? 'n/d'" hint="Identificatore build run" />
      <FeatureSummaryCard title="Feature Set" :value="run?.feature_set_version?.name ?? 'n/d'" hint="Versione usata" />
      <FeatureSummaryCard title="Draws" :value="run?.total_draws_processed ?? 0" hint="Target elaborati" />
      <FeatureSummaryCard title="Rows" :value="run?.total_rows_generated ?? 0" hint="Righe draw × numero" />
      <FeatureSummaryCard
        title="Completezza"
        :value="run?.completeness_ratio !== null && run?.completeness_ratio !== undefined ? `${(run.completeness_ratio * 100).toFixed(1)}%` : 'n/d'"
        hint="Storico disponibile rispetto al max lookback"
      />
      <FeatureSummaryCard
        title="Range"
        :value="run?.draw_range_start_ts ? formatDateTime(run.draw_range_start_ts) : 'all draws'"
        :hint="run?.draw_range_end_ts ? formatDateTime(run.draw_range_end_ts) : 'fino all’ultimo draw disponibile'"
      />
    </section>

    <section class="panel">
      <h3>Warnings</h3>
      <ul v-if="warnings.length > 0" class="warning-list">
        <li v-for="warning in warnings" :key="warning">{{ warning }}</li>
      </ul>
      <p v-else class="muted-text">Nessun warning registrato.</p>
    </section>

    <section class="panel">
      <h3>Schema Summary</h3>
      <pre>{{ JSON.stringify(schemaSummary, null, 2) }}</pre>
    </section>

    <section class="panel">
      <h3>Sample Feature Rows</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Draw</th>
              <th>Numero</th>
              <th>Target</th>
              <th>Feature preview</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="value in values" :key="value.id">
              <td>{{ value.draw_id }}</td>
              <td>{{ value.number }}</td>
              <td>{{ value.target_vector.target_value }}</td>
              <td class="feature-preview">{{ JSON.stringify(value.feature_vector) }}</td>
            </tr>
            <tr v-if="!loading && values.length === 0">
              <td colspan="4" class="muted-text">Nessuna feature row disponibile.</td>
            </tr>
          </tbody>
        </table>
      </div>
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

.warning-list {
  margin: 0;
  padding-left: 18px;
  color: var(--warning);
}

pre {
  margin: 0;
  padding: 16px;
  border-radius: 14px;
  background: #f4f7fb;
  overflow-x: auto;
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
  padding: 12px 8px;
  border-bottom: 1px solid var(--border);
  text-align: left;
  vertical-align: top;
}

th {
  color: var(--muted);
}

.feature-preview {
  font-family: "SFMono-Regular", Consolas, "Liberation Mono", monospace;
  font-size: 0.82rem;
  white-space: normal;
  word-break: break-word;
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
