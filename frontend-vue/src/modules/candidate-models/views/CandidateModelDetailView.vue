<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import ActiveModelCard from '../components/ActiveModelCard.vue'
import CandidateEvaluationCard from '../components/CandidateEvaluationCard.vue'
import CandidateStatusBadge from '../components/CandidateStatusBadge.vue'
import {
  createApprovalRequest,
  createShadowRun,
  evaluateCandidate,
  fetchActiveModel,
  fetchCandidate,
  promoteActiveModel,
  type ActiveModelRegistryItem,
  type CandidateDetailResponse,
} from '../../../services/api'

const route = useRoute()
const loading = ref(false)
const evaluating = ref(false)
const promoting = ref(false)
const creatingShadow = ref(false)
const creatingApproval = ref(false)
const error = ref<string | null>(null)
const force = ref(false)
const reason = ref('')
const candidate = ref<CandidateDetailResponse | null>(null)
const activeModel = ref<ActiveModelRegistryItem | null>(null)

const canPromote = computed(() => candidate.value?.candidate_evaluation?.evaluation_status === 'promotable')

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [candidateResponse, activeResponse] = await Promise.all([
      fetchCandidate(route.params.id as string),
      fetchActiveModel(),
    ])

    candidate.value = candidateResponse
    activeModel.value = activeResponse
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleEvaluate() {
  evaluating.value = true
  error.value = null

  try {
    await evaluateCandidate(route.params.id as string)
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    evaluating.value = false
  }
}

async function handlePromote() {
  promoting.value = true
  error.value = null

  try {
    await promoteActiveModel({
      model_registry_id: route.params.id as string,
      force: force.value,
      reason: reason.value.trim() || null,
    })
    force.value = false
    reason.value = ''
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    promoting.value = false
  }
}

async function handleCreateShadow() {
  creatingShadow.value = true
  error.value = null

  try {
    await createShadowRun({
      model_registry_id: route.params.id as string,
      reason: 'Created from candidate detail UI.',
    })
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    creatingShadow.value = false
  }
}

async function handleCreateApproval() {
  creatingApproval.value = true
  error.value = null

  try {
    await createApprovalRequest({
      model_registry_id: route.params.id as string,
      candidate_evaluation_id: candidate.value?.candidate_evaluation?.id ?? null,
      request_type: 'promotion',
      context_json: { origin: 'candidate_detail_ui' },
    })
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    creatingApproval.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="detail-page">
    <section class="hero-card">
      <div>
        <h2>Candidate Detail</h2>
        <p>Dettaglio completo del candidato con evaluation, ultimo backtest, report e promozione manuale.</p>
      </div>
      <CandidateStatusBadge :value="candidate?.candidate_evaluation?.evaluation_status" />
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="action-panel">
      <button class="secondary-button" :disabled="evaluating" @click="handleEvaluate">
        {{ evaluating ? 'Evaluating...' : 'Evaluate Candidate' }}
      </button>

      <button class="secondary-button" :disabled="creatingShadow" @click="handleCreateShadow">
        {{ creatingShadow ? 'Creating...' : 'Create Shadow Run' }}
      </button>

      <button class="secondary-button" :disabled="creatingApproval" @click="handleCreateApproval">
        {{ creatingApproval ? 'Opening...' : 'Open Approval Request' }}
      </button>

      <label class="force-toggle">
        <input v-model="force" type="checkbox" />
        <span>Force promotion</span>
      </label>

      <input v-model="reason" class="reason-input" type="text" placeholder="Motivazione promozione / override" />

      <button class="primary-button" :disabled="promoting || (!canPromote && !force)" @click="handlePromote">
        {{ promoting ? 'Promoting...' : 'Promote to Active' }}
      </button>

      <RouterLink class="workflow-link" :to="`/promotion-workflow/${route.params.id as string}`">
        Open Workflow
      </RouterLink>
    </section>

    <CandidateEvaluationCard :candidate="candidate" />

    <section class="panel">
      <h3>Model Snapshot</h3>
      <pre>{{ JSON.stringify({ model_registry: candidate?.model_registry, training_run: candidate?.training_run, latest_backtest: candidate?.latest_backtest, latest_improvement_event: candidate?.latest_improvement_event, latest_report: candidate?.latest_report }, null, 2) }}</pre>
    </section>

    <section class="panel">
      <h3>Health Flags</h3>
      <ul v-if="(candidate?.health_flags ?? []).length > 0">
        <li v-for="flag in candidate?.health_flags ?? []" :key="flag">{{ flag }}</li>
      </ul>
      <p v-else class="muted-text">Nessun health flag registrato.</p>
    </section>

    <ActiveModelCard :active-model="activeModel" />
  </div>
</template>

<style scoped>
.detail-page {
  display: grid;
  gap: 20px;
}

.hero-card,
.panel,
.action-panel {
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

.action-panel {
  display: grid;
  gap: 12px;
  grid-template-columns: auto auto auto auto 1fr auto auto;
  align-items: center;
}

.primary-button,
.secondary-button {
  border: 0;
  border-radius: 12px;
  padding: 12px 16px;
  cursor: pointer;
}

.primary-button {
  background: var(--primary);
  color: #fff;
}

.secondary-button {
  background: var(--surface-soft);
}

.workflow-link {
  color: var(--primary);
  font-weight: 600;
  text-align: center;
}

.reason-input {
  width: 100%;
  border-radius: 12px;
  border: 1px solid var(--border);
  padding: 12px 14px;
}

.force-toggle {
  display: inline-flex;
  gap: 8px;
  align-items: center;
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

  .action-panel {
    grid-template-columns: 1fr;
  }
}
</style>
