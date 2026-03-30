<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import FeatureBuildRunTable from '../components/FeatureBuildRunTable.vue'
import FeatureSetCard from '../components/FeatureSetCard.vue'
import {
  createAdvancedDefaultFeatureSet,
  createDefaultFeatureSet,
  createFeatureBuildRun,
  fetchFeatureBuildRuns,
  fetchFeatureSets,
  type FeatureBuildRun,
  type FeatureSet,
} from '../../../services/api'

const loading = ref(false)
const error = ref<string | null>(null)
const creatingFeatureSet = ref(false)
const creatingAdvancedFeatureSet = ref(false)
const buildingFeatureSetId = ref<number | null>(null)
const featureSets = ref<FeatureSet[]>([])
const featureBuildRuns = ref<FeatureBuildRun[]>([])

const activeFeatureSet = computed(() => featureSets.value[0] ?? null)

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [featureSetResponse, featureBuildResponse] = await Promise.all([
      fetchFeatureSets(),
      fetchFeatureBuildRuns(),
    ])

    featureSets.value = featureSetResponse.data
    featureBuildRuns.value = featureBuildResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleCreateDefaultFeatureSet() {
  creatingFeatureSet.value = true
  error.value = null

  try {
    await createDefaultFeatureSet()
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    creatingFeatureSet.value = false
  }
}

async function handleBuild(featureSetId: number) {
  buildingFeatureSetId.value = featureSetId
  error.value = null

  try {
    await createFeatureBuildRun(featureSetId)
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    buildingFeatureSetId.value = null
  }
}

async function handleCreateAdvancedDefaultFeatureSet() {
  creatingAdvancedFeatureSet.value = true
  error.value = null

  try {
    await createAdvancedDefaultFeatureSet()
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    creatingAdvancedFeatureSet.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="feature-lab-page">
    <section class="hero-card">
      <div>
        <h2>Feature Lab</h2>
        <p>
          Gestione del feature set versionato e dei build run point-in-time safe per il dataset
          draw × numero.
        </p>
      </div>
      <div class="hero-actions">
        <button class="primary-button" :disabled="creatingFeatureSet" @click="handleCreateDefaultFeatureSet">
          {{ creatingFeatureSet ? 'Creazione...' : 'Crea default v1' }}
        </button>
        <button
          class="primary-button"
          :disabled="creatingAdvancedFeatureSet"
          @click="handleCreateAdvancedDefaultFeatureSet"
        >
          {{ creatingAdvancedFeatureSet ? 'Creazione...' : 'Crea default v2' }}
        </button>
        <button
          class="secondary-button"
          :disabled="!activeFeatureSet || buildingFeatureSetId !== null"
          @click="activeFeatureSet && handleBuild(activeFeatureSet.id)"
        >
          {{ buildingFeatureSetId ? 'Build in corso...' : 'Lancia build default' }}
        </button>
        <RouterLink class="secondary-link" to="/feature-usefulness">Usefulness</RouterLink>
      </div>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="grid-section">
      <FeatureSetCard
        v-for="featureSet in featureSets"
        :key="featureSet.id"
        :feature-set="featureSet"
        :busy="buildingFeatureSetId === featureSet.id"
        @build="handleBuild(featureSet.id)"
      />
      <article v-if="!loading && featureSets.length === 0" class="empty-card">
        <h3>Nessun feature set</h3>
        <p>Crea il set default v1 per attivare la pipeline di build.</p>
      </article>
    </section>

    <section class="runs-section">
      <div class="section-heading">
        <div>
          <h3>Feature Build Runs</h3>
          <p>Stato, draw processati, righe generate e completeness ratio.</p>
        </div>
      </div>

      <FeatureBuildRunTable :runs="featureBuildRuns" />
    </section>
  </div>
</template>

<style scoped>
.feature-lab-page {
  display: grid;
  gap: 20px;
}

.hero-card,
.empty-card {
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
.section-heading h3,
.empty-card h3,
.hero-card p,
.section-heading p,
.empty-card p {
  margin: 0;
}

.hero-card p,
.section-heading p,
.empty-card p {
  color: var(--muted);
}

.hero-actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.grid-section {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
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
  color: var(--text);
}

.secondary-link {
  display: inline-flex;
  align-items: center;
  background: var(--surface-soft);
  color: var(--text);
}

.primary-button:disabled,
.secondary-button:disabled {
  opacity: 0.65;
  cursor: wait;
}

.section-heading {
  margin-bottom: 12px;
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
