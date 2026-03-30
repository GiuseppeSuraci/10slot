<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import TrainingRunTable from '../components/TrainingRunTable.vue'
import {
  createMultiModelTrainingRun,
  createTrainingRun,
  fetchBenchmarks,
  fetchFeatureBuildRuns,
  fetchTrainingRuns,
  seedDefaultBenchmarks,
  type BenchmarkItem,
  type FeatureBuildRun,
  type TrainingRunItem,
} from '../../../services/api'

const loading = ref(false)
const error = ref<string | null>(null)
const seeding = ref(false)
const running = ref(false)
const runningMulti = ref(false)
const benchmarks = ref<BenchmarkItem[]>([])
const trainingRuns = ref<TrainingRunItem[]>([])
const featureBuildRuns = ref<FeatureBuildRun[]>([])

const latestFeatureBuildRun = computed(() => featureBuildRuns.value[0] ?? null)

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [benchmarkResponse, trainingResponse, featureBuildResponse] = await Promise.all([
      fetchBenchmarks(),
      fetchTrainingRuns(),
      fetchFeatureBuildRuns(),
    ])

    benchmarks.value = benchmarkResponse.data
    trainingRuns.value = trainingResponse.data
    featureBuildRuns.value = featureBuildResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleSeedBenchmarks() {
  seeding.value = true
  error.value = null
  try {
    await seedDefaultBenchmarks()
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    seeding.value = false
  }
}

async function handleRunTraining() {
  if (!latestFeatureBuildRun.value) {
    return
  }

  running.value = true
  error.value = null
  try {
    await createTrainingRun(latestFeatureBuildRun.value.id)
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    running.value = false
  }
}

async function handleRunMultiModelTraining() {
  if (!latestFeatureBuildRun.value) {
    return
  }

  runningMulti.value = true
  error.value = null
  try {
    await createMultiModelTrainingRun({
      feature_build_run_id: latestFeatureBuildRun.value.id,
      algorithms: ['logistic_regression', 'random_forest', 'lightgbm', 'xgboost'],
      calibration_enabled: false,
    })
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    runningMulti.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="training-page">
    <section class="hero-card">
      <div>
        <h2>Training Runs</h2>
        <p>Training v1 su feature values point-in-time safe, con benchmark obbligatori e model registry.</p>
      </div>
      <div class="hero-actions">
        <button class="secondary-button" :disabled="seeding" @click="handleSeedBenchmarks">
          {{ seeding ? 'Seeding...' : 'Seed default benchmarks' }}
        </button>
        <button class="primary-button" :disabled="running || !latestFeatureBuildRun" @click="handleRunTraining">
          {{ running ? 'Training...' : 'Lancia training su ultimo feature build' }}
        </button>
        <button class="primary-button" :disabled="runningMulti || !latestFeatureBuildRun" @click="handleRunMultiModelTraining">
          {{ runningMulti ? 'Batch...' : 'Lancia multi-modello' }}
        </button>
        <RouterLink class="secondary-link" to="/training-rankings">Apri rankings</RouterLink>
      </div>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <article class="summary-card">
        <span class="label">Benchmarks attivi</span>
        <strong>{{ benchmarks.length }}</strong>
      </article>
      <article class="summary-card">
        <span class="label">Training runs</span>
        <strong>{{ trainingRuns.length }}</strong>
      </article>
      <article class="summary-card">
        <span class="label">Ultimo feature build</span>
        <strong>{{ latestFeatureBuildRun?.id.slice(0, 8) ?? 'n/d' }}</strong>
      </article>
    </section>

    <TrainingRunTable :runs="trainingRuns" />
  </div>
</template>

<style scoped>
.training-page {
  display: grid;
  gap: 20px;
}

.hero-card,
.summary-card {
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
.hero-card p {
  margin: 0;
}

.hero-card p,
.label {
  color: var(--muted);
}

.hero-actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.primary-button,
.secondary-button,
.secondary-link {
  padding: 12px 16px;
  border-radius: 12px;
  border: 0;
  cursor: pointer;
  text-decoration: none;
}

.primary-button {
  background: var(--primary);
  color: #fff;
}

.secondary-button {
  background: var(--surface-soft);
}

.secondary-link {
  display: inline-flex;
  align-items: center;
  background: var(--surface-soft);
  color: var(--text);
}

.summary-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
