<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import FeatureGroupSummaryCard from '../components/FeatureGroupSummaryCard.vue'
import FeatureUsefulnessTable from '../components/FeatureUsefulnessTable.vue'
import {
  createAdvancedDefaultFeatureSet,
  createFeatureSetComparison,
  createFeatureUsefulnessRun,
  fetchFeatureSets,
  fetchFeatureUsefulnessRun,
  fetchFeatureUsefulnessRuns,
  type FeatureSet,
  type FeatureUsefulnessRun,
} from '../../../services/api'

const router = useRouter()

const loading = ref(false)
const working = ref(false)
const error = ref<string | null>(null)
const featureSets = ref<FeatureSet[]>([])
const usefulnessRuns = ref<FeatureUsefulnessRun[]>([])
const selectedRun = ref<FeatureUsefulnessRun | null>(null)

const featureSetV1 = computed(() => featureSets.value.find((item) => item.version === 'v1') ?? null)
const featureSetV2 = computed(() => featureSets.value.find((item) => item.version === 'v2') ?? null)
const selectedFeatureSetId = ref<number | null>(null)

const summaryCards = computed(() => {
  const run = selectedRun.value
  const summary = run?.summary_json ?? {}

  return [
    {
      title: 'Run Summary',
      items: [
        { label: 'Feature count', value: Number(summary.feature_count ?? 0) },
        { label: 'Avg usefulness', value: Number(summary.average_usefulness_score ?? 0).toFixed(3) },
        { label: 'Strong', value: Number(summary.strong_count ?? 0) },
        { label: 'Redundant', value: Number(summary.redundant_count ?? 0) },
      ],
    },
    {
      title: 'Feature Set Coverage',
      items: [
        { label: 'v1 features', value: featureSetV1.value?.feature_schema?.feature_names?.length ?? 0 },
        { label: 'v2 features', value: featureSetV2.value?.feature_schema?.feature_names?.length ?? 0 },
        { label: 'v2 groups', value: (featureSetV2.value?.feature_schema?.feature_groups as unknown[] | undefined)?.length ?? 0 },
        { label: 'Point-in-time', value: featureSetV2.value?.point_in_time_safe ? 'safe' : 'review' },
      ],
    },
  ]
})

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [setsResponse, runsResponse] = await Promise.all([
      fetchFeatureSets(),
      fetchFeatureUsefulnessRuns(),
    ])

    featureSets.value = setsResponse.data
    usefulnessRuns.value = runsResponse.data
    selectedFeatureSetId.value = featureSetV2.value?.id ?? featureSetV1.value?.id ?? null

    if (usefulnessRuns.value[0]?.id) {
      selectedRun.value = await fetchFeatureUsefulnessRun(usefulnessRuns.value[0].id)
    }
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function ensureV2(): Promise<number> {
  if (featureSetV2.value) {
    return featureSetV2.value.id
  }

  const created = await createAdvancedDefaultFeatureSet()
  featureSets.value = [created, ...featureSets.value.filter((item) => item.id !== created.id)]
  return created.id
}

async function handleCreateUsefulnessRun() {
  working.value = true
  error.value = null

  try {
    const featureSetId = selectedFeatureSetId.value ?? await ensureV2()
    const run = await createFeatureUsefulnessRun({ feature_set_version_id: featureSetId })
    selectedRun.value = await fetchFeatureUsefulnessRun(run.id)
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    working.value = false
  }
}

async function handleOpenComparison() {
  working.value = true
  error.value = null

  try {
    const v2Id = await ensureV2()

    if (!featureSetV1.value) {
      throw new Error('Feature set v1 non disponibile')
    }

    const comparison = await createFeatureSetComparison({
      primary_feature_set_version_id: v2Id,
      secondary_feature_set_version_id: featureSetV1.value.id,
      comparison_scope: 'schema_metadata',
    })

    await router.push(`/feature-set-comparisons/${comparison.id}`)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    working.value = false
  }
}

async function selectRun(id: string) {
  selectedRun.value = await fetchFeatureUsefulnessRun(id)
}

onMounted(loadData)
</script>

<template>
  <div class="page">
    <section class="hero-card">
      <div>
        <h2>Feature Usefulness</h2>
        <p>
          Analisi leggibile di feature forti, deboli e ridondanti per confrontare in modo esplicito
          i feature set v1 e v2.
        </p>
      </div>
      <div class="hero-actions">
        <button class="primary-button" :disabled="working" @click="handleCreateUsefulnessRun">
          {{ working ? 'Analisi in corso...' : 'Lancia usefulness v2' }}
        </button>
        <button class="secondary-button" :disabled="working" @click="handleOpenComparison">
          Confronta v1 vs v2
        </button>
      </div>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <FeatureGroupSummaryCard
        v-for="card in summaryCards"
        :key="card.title"
        :title="card.title"
        :items="card.items"
      />
    </section>

    <section class="content-grid">
      <article class="side-card">
        <h3>Usefulness Runs</h3>
        <div class="run-list">
          <button
            v-for="run in usefulnessRuns"
            :key="run.id"
            class="run-button"
            :class="{ active: selectedRun?.id === run.id }"
            @click="selectRun(run.id)"
          >
            <strong>{{ run.feature_set_version?.name ?? `Feature set #${run.feature_set_version_id}` }}</strong>
            <span>{{ run.method }}</span>
            <span>{{ run.status }}</span>
          </button>
        </div>
      </article>

      <section class="detail-stack">
        <FeatureUsefulnessTable :items="selectedRun?.items ?? []" />
      </section>
    </section>
  </div>
</template>

<style scoped>
.page,
.detail-stack {
  display: grid;
  gap: 20px;
}

.hero-card,
.side-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.hero-card {
  display: flex;
  justify-content: space-between;
  gap: 24px;
  align-items: center;
}

.hero-card h2,
.hero-card p,
.side-card h3 {
  margin: 0;
}

.hero-card p {
  color: var(--muted);
}

.hero-actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.summary-grid,
.content-grid {
  display: grid;
  gap: 16px;
}

.summary-grid {
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
}

.content-grid {
  grid-template-columns: 320px minmax(0, 1fr);
}

.run-list {
  display: grid;
  gap: 10px;
  margin-top: 14px;
}

.run-button {
  border: 1px solid var(--border);
  background: var(--surface-soft);
  border-radius: 14px;
  padding: 12px;
  text-align: left;
  display: grid;
  gap: 4px;
  cursor: pointer;
}

.run-button.active {
  border-color: var(--primary);
}

.run-button span {
  color: var(--muted);
  font-size: 0.88rem;
}

.primary-button,
.secondary-button {
  padding: 12px 16px;
  border-radius: 12px;
  border: 0;
  cursor: pointer;
}

.primary-button {
  background: var(--primary);
  color: #fff;
}

.secondary-button {
  background: var(--surface-soft);
  color: var(--text);
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}

@media (max-width: 980px) {
  .hero-card,
  .content-grid {
    grid-template-columns: 1fr;
  }

  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
