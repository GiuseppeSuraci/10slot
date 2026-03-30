<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import BenchmarkComparisonCard from '../components/BenchmarkComparisonCard.vue'
import TrainingSummaryCard from '../components/TrainingSummaryCard.vue'
import { fetchTrainingRun, type TrainingRunItem } from '../../../services/api'

const route = useRoute()
const loading = ref(false)
const error = ref<string | null>(null)
const run = ref<TrainingRunItem | null>(null)

const warnings = computed(() => {
  const policy = run.value?.ranking_policy
  const warningsValue = policy?.warnings
  return Array.isArray(warningsValue) ? warningsValue : []
})

async function loadDetail() {
  loading.value = true
  error.value = null

  try {
    run.value = await fetchTrainingRun(route.params.id as string)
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
        <h2>Training Run Detail</h2>
        <p>Metriche modello, confronto benchmark, MLflow e model registry.</p>
      </div>
      <span class="status-pill">{{ run?.status ?? 'loading' }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <TrainingSummaryCard title="Algorithm" :value="run?.algorithm ?? 'n/d'" hint="Modello allenato" />
      <TrainingSummaryCard title="Train Rows" :value="run?.train_rows ?? 0" hint="Righe di training" />
      <TrainingSummaryCard title="Validation Rows" :value="run?.validation_rows ?? 0" hint="Holdout temporale" />
      <TrainingSummaryCard title="Top 10" :value="typeof run?.metrics?.top_10_hit_rate === 'number' ? run.metrics.top_10_hit_rate.toFixed(3) : 'n/d'" hint="Hit rate top 10 per draw" />
      <TrainingSummaryCard title="Top 20" :value="typeof run?.metrics?.top_20_hit_rate === 'number' ? run.metrics.top_20_hit_rate.toFixed(3) : 'n/d'" hint="Hit rate top 20 per draw" />
      <TrainingSummaryCard title="MLflow" :value="run?.mlflow_run_id ?? 'fallback'" hint="Tracking run id" />
    </section>

    <section class="panel">
      <h3>Summary</h3>
      <pre>{{ JSON.stringify({ metrics: run?.metrics, hyperparams: run?.hyperparams, dataset_range: { start: run?.dataset_start_ts, end: run?.dataset_end_ts } }, null, 2) }}</pre>
    </section>

    <BenchmarkComparisonCard :benchmark-metrics="run?.benchmark_metrics ?? null" />

    <section class="panel">
      <h3>Model Registry</h3>
      <pre>{{ JSON.stringify(run?.model_registry ?? {}, null, 2) }}</pre>
      <a v-if="run?.mlflow_url" :href="run.mlflow_url" target="_blank" rel="noreferrer" class="external-link">Apri MLflow</a>
    </section>

    <section class="panel">
      <h3>Warnings</h3>
      <ul v-if="warnings.length > 0">
        <li v-for="warning in warnings" :key="warning">{{ warning }}</li>
      </ul>
      <p v-else class="muted-text">Nessun warning registrato nel dettaglio run.</p>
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
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
