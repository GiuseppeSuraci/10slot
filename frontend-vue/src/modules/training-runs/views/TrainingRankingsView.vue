<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import AlgorithmComparisonTable from '../components/AlgorithmComparisonTable.vue'
import ChampionCard from '../components/ChampionCard.vue'
import {
  createMultiModelTrainingRun,
  fetchFeatureBuildRuns,
  fetchTrainingRankings,
  type FeatureBuildRun,
  type TrainingModelRankingItem,
} from '../../../services/api'

const loading = ref(false)
const running = ref(false)
const error = ref<string | null>(null)
const rankings = ref<TrainingModelRankingItem[]>([])
const featureBuildRuns = ref<FeatureBuildRun[]>([])

const latestFeatureBuildRun = computed(() => featureBuildRuns.value[0] ?? null)
const latestRanking = computed(() => rankings.value[0] ?? null)

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [rankingResponse, featureBuildResponse] = await Promise.all([
      fetchTrainingRankings(),
      fetchFeatureBuildRuns(),
    ])
    rankings.value = rankingResponse.data
    featureBuildRuns.value = featureBuildResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleRunMultiModel() {
  if (!latestFeatureBuildRun.value) return

  running.value = true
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
    running.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page">
    <section class="hero-card">
      <div>
        <h2>Training Rankings</h2>
        <p>Champion e challengers per confronto multi-modello e multi-feature-set.</p>
      </div>
      <button class="primary-button" :disabled="running || !latestFeatureBuildRun" @click="handleRunMultiModel">
        {{ running ? 'Training...' : 'Lancia batch multi-modello' }}
      </button>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid" v-if="latestRanking">
      <ChampionCard
        title="Champion corrente"
        :champion-label="latestRanking.champion_training_run_id?.slice(0, 8) ?? 'n/d'"
        :hint="latestRanking.ranking_scope"
      />
      <ChampionCard
        title="Scope"
        :champion-label="latestRanking.ranking_scope"
        :hint="latestRanking.algorithm_family ?? 'multi-family'"
      />
    </section>

    <AlgorithmComparisonTable :rows="(latestRanking?.ranking_json?.ranked_runs as Array<Record<string, unknown>>) ?? []" />

    <section class="panel">
      <h3>Ranking disponibili</h3>
      <div class="ranking-links">
        <div
          v-for="ranking in rankings"
          :key="ranking.id"
          class="ranking-link"
        >
          {{ ranking.ranking_scope }} · {{ ranking.champion_training_run_id?.slice(0, 8) ?? 'n/d' }}
        </div>
      </div>
    </section>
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

.ranking-links {
  margin-top: 12px;
  display: grid;
  gap: 10px;
}

.ranking-link {
  padding: 12px;
  border-radius: 12px;
  background: var(--surface-soft);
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
</style>
