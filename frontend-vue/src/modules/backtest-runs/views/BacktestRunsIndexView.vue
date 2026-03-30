<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import BacktestRunTable from '../components/BacktestRunTable.vue'
import { createBacktestRun, fetchBacktestRuns, fetchFeatureBuildRuns, type BacktestRunItem, type FeatureBuildRun } from '../../../services/api'

const loading = ref(false)
const error = ref<string | null>(null)
const running = ref(false)
const runs = ref<BacktestRunItem[]>([])
const featureBuildRuns = ref<FeatureBuildRun[]>([])

const latestFeatureBuildRun = computed(() => featureBuildRuns.value[0] ?? null)

async function loadData() {
  loading.value = true
  error.value = null
  try {
    const [runResponse, featureBuildResponse] = await Promise.all([
      fetchBacktestRuns(),
      fetchFeatureBuildRuns(),
    ])
    runs.value = runResponse.data
    featureBuildRuns.value = featureBuildResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleRunBacktest() {
  if (!latestFeatureBuildRun.value) return

  running.value = true
  error.value = null
  try {
    await createBacktestRun(latestFeatureBuildRun.value.id, {
      minimum_train_draws: 1,
      test_draws_per_window: 1,
      step_draws: 1,
      window_strategy: 'expanding',
    })
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    running.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="backtest-page">
    <section class="hero-card">
      <div>
        <h2>Backtest Runs</h2>
        <p>Walk-forward temporale con persistenza prediction-level e benchmark comparison per finestra.</p>
      </div>
      <button class="primary-button" :disabled="running || !latestFeatureBuildRun" @click="handleRunBacktest">
        {{ running ? 'Backtest...' : 'Lancia backtest su ultimo feature build' }}
      </button>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <BacktestRunTable :runs="runs" />
  </div>
</template>

<style scoped>
.backtest-page {
  display: grid;
  gap: 20px;
}

.hero-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.hero-card h2,
.hero-card p {
  margin: 0;
}

.hero-card p {
  color: var(--muted);
}

.primary-button {
  padding: 12px 16px;
  border-radius: 12px;
  border: 0;
  background: var(--primary);
  color: #fff;
  cursor: pointer;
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
