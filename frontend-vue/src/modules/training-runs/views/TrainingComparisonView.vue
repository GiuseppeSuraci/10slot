<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import AlgorithmComparisonTable from '../components/AlgorithmComparisonTable.vue'
import CalibrationSummaryCard from '../components/CalibrationSummaryCard.vue'
import ChampionCard from '../components/ChampionCard.vue'
import {
  createCalibrationRun,
  fetchCalibrationRun,
  fetchTrainingComparison,
  type CalibrationRunItem,
  type TrainingModelComparisonItem,
} from '../../../services/api'

const route = useRoute()
const loading = ref(false)
const calibrating = ref(false)
const error = ref<string | null>(null)
const comparison = ref<TrainingModelComparisonItem | null>(null)
const calibration = ref<CalibrationRunItem | null>(null)

async function loadData() {
  loading.value = true
  error.value = null

  try {
    comparison.value = await fetchTrainingComparison(String(route.params.id))
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleCalibration() {
  if (!comparison.value?.champion_training_run_id) return

  calibrating.value = true
  error.value = null

  try {
    const run = await createCalibrationRun({
      training_run_id: comparison.value.champion_training_run_id,
      calibration_method: 'sigmoid',
    })
    calibration.value = await fetchCalibrationRun(run.id)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    calibrating.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page">
    <section class="hero-card">
      <div>
        <h2>Training Comparison</h2>
        <p>Delta metriche, champion/challenger e calibration opzionale.</p>
      </div>
      <button class="secondary-button" :disabled="calibrating || !comparison?.champion_training_run_id" @click="handleCalibration">
        {{ calibrating ? 'Calibration...' : 'Calibra champion' }}
      </button>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid" v-if="comparison">
      <ChampionCard
        title="Champion"
        :champion-label="comparison.champion_training_run_id?.slice(0, 8) ?? 'n/d'"
        :hint="comparison.comparison_scope"
      />
      <ChampionCard
        title="Primary vs Secondary"
        :champion-label="`${comparison.primary_training_run_id.slice(0, 8)} / ${comparison.secondary_training_run_id?.slice(0, 8) ?? 'auto'}`"
      />
    </section>

    <section class="panel">
      <h3>Delta Metriche</h3>
      <pre>{{ JSON.stringify(comparison?.comparison_json ?? {}, null, 2) }}</pre>
    </section>

    <AlgorithmComparisonTable
      :rows="comparison ? [
        {
          training_run_id: comparison.primary_training_run_id,
          algorithm_family: comparison.primary_training_run?.algorithm_family,
          feature_set_version_id: comparison.primary_training_run?.feature_set_version_id,
          score: (comparison.comparison_json?.summary as Record<string, unknown> | undefined)?.primary_score,
          metrics: comparison.primary_training_run?.metrics ?? {}
        },
        {
          training_run_id: comparison.secondary_training_run_id,
          algorithm_family: comparison.secondary_training_run?.algorithm_family,
          feature_set_version_id: comparison.secondary_training_run?.feature_set_version_id,
          score: (comparison.comparison_json?.summary as Record<string, unknown> | undefined)?.secondary_score,
          metrics: comparison.secondary_training_run?.metrics ?? {}
        }
      ] : []"
    />

    <CalibrationSummaryCard :calibration="calibration" />
  </div>
</template>

<style scoped>
.page {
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

.hero-card p {
  color: var(--muted);
}

.summary-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
}

.secondary-button {
  padding: 12px 16px;
  border-radius: 12px;
  border: 0;
  background: var(--surface-soft);
  cursor: pointer;
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}

pre {
  margin: 12px 0 0;
  padding: 16px;
  border-radius: 14px;
  background: #f4f7fb;
  overflow-x: auto;
  white-space: pre-wrap;
}
</style>
