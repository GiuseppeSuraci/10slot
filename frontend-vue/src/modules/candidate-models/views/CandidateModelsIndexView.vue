<script setup lang="ts">
import { onMounted, ref } from 'vue'

import ActiveModelCard from '../components/ActiveModelCard.vue'
import CandidateStatusBadge from '../components/CandidateStatusBadge.vue'
import {
  evaluateCandidate,
  fetchActiveModel,
  fetchCandidates,
  type ActiveModelRegistryItem,
  type CandidateListItem,
} from '../../../services/api'

const loading = ref(false)
const error = ref<string | null>(null)
const evaluatingId = ref<string | null>(null)
const candidates = ref<CandidateListItem[]>([])
const activeModel = ref<ActiveModelRegistryItem | null>(null)

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [candidateResponse, activeResponse] = await Promise.all([
      fetchCandidates(),
      fetchActiveModel(),
    ])

    candidates.value = candidateResponse.data
    activeModel.value = activeResponse
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleEvaluate(id: string) {
  evaluatingId.value = id
  error.value = null

  try {
    await evaluateCandidate(id)
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    evaluatingId.value = null
  }
}

onMounted(loadData)
</script>

<template>
  <div class="candidate-page">
    <section class="hero-card">
      <div>
        <h2>Candidate Models</h2>
        <p>Valutazione governata dei modelli registrati, con gate espliciti e promozione solo manuale assistita.</p>
      </div>
      <span class="muted-copy">{{ loading ? 'Loading...' : `${candidates.length} candidati` }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <ActiveModelCard :active-model="activeModel" />

    <section class="panel">
      <div class="panel-head">
        <div>
          <h3>Candidate List</h3>
          <p>Stato governance, confidence e segnali principali per ogni modello registrato.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Model</th>
              <th>Version</th>
              <th>Status</th>
              <th>Governance</th>
              <th>Promotable</th>
              <th>Confidence</th>
              <th>Classification</th>
              <th>Decision</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="candidate in candidates" :key="candidate.model_registry_id">
              <td>{{ candidate.model_name }}</td>
              <td>{{ candidate.model_version }}</td>
              <td><CandidateStatusBadge :value="candidate.evaluation_status" /></td>
              <td>{{ typeof candidate.governance_score === 'number' ? candidate.governance_score.toFixed(3) : 'n/d' }}</td>
              <td>{{ typeof candidate.promotable_score === 'number' ? candidate.promotable_score.toFixed(3) : 'n/d' }}</td>
              <td>{{ typeof candidate.confidence_score === 'number' ? candidate.confidence_score.toFixed(3) : 'n/d' }}</td>
              <td>{{ candidate.latest_classification ?? 'n/d' }}</td>
              <td>{{ candidate.decision_hint ?? 'n/d' }}</td>
              <td class="actions">
                <button class="secondary-button" :disabled="evaluatingId === candidate.model_registry_id" @click="handleEvaluate(candidate.model_registry_id)">
                  {{ evaluatingId === candidate.model_registry_id ? 'Evaluating...' : 'Evaluate' }}
                </button>
                <RouterLink class="detail-link" :to="`/candidates/${candidate.model_registry_id}`">Open detail</RouterLink>
                <RouterLink class="detail-link" :to="`/promotion-workflow/${candidate.model_registry_id}`">Workflow</RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<style scoped>
.candidate-page {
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
.panel p,
.muted-copy {
  color: var(--muted);
}

.panel-head {
  margin-bottom: 16px;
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
  padding: 12px 10px;
  border-bottom: 1px solid var(--border);
}

th {
  color: var(--muted);
  font-weight: 600;
}

.actions {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
}

.secondary-button,
.detail-link {
  border-radius: 12px;
  padding: 10px 12px;
}

.secondary-button {
  border: 0;
  background: var(--surface-soft);
  cursor: pointer;
}

.detail-link {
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
