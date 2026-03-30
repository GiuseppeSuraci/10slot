<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import ApprovalRequestCard from '../components/ApprovalRequestCard.vue'
import ShadowObservationTable from '../components/ShadowObservationTable.vue'
import ShadowRunCard from '../components/ShadowRunCard.vue'
import {
  createApprovalRequest,
  fetchApprovalRequest,
  fetchShadowObservations,
  fetchShadowRun,
  recordShadowObservation,
  type ApprovalRequestItem,
  type ShadowObservationItem,
  type ShadowRunItem,
} from '../../../services/api'

const route = useRoute()
const loading = ref(false)
const observing = ref(false)
const creatingApproval = ref(false)
const error = ref<string | null>(null)
const shadowRun = ref<ShadowRunItem | null>(null)
const observations = ref<ShadowObservationItem[]>([])
const approval = ref<ApprovalRequestItem | null>(null)
const activeScore = ref('0.10')
const candidateScore = ref('0.12')

const readyForApproval = computed(() => shadowRun.value?.decision_hint === 'ready_for_approval')

async function loadData() {
  loading.value = true
  error.value = null
  try {
    const [runResponse, obsResponse] = await Promise.all([
      fetchShadowRun(route.params.id as string),
      fetchShadowObservations(route.params.id as string),
    ])
    shadowRun.value = runResponse
    observations.value = obsResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleObserve() {
  observing.value = true
  error.value = null
  try {
    await recordShadowObservation(route.params.id as string, {
      active_payload_json: { score: Number(activeScore.value) },
      candidate_payload_json: { score: Number(candidateScore.value) },
    })
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    observing.value = false
  }
}

async function handleCreateApproval() {
  if (!shadowRun.value) return
  creatingApproval.value = true
  error.value = null
  try {
    const created = await createApprovalRequest({
      model_registry_id: shadowRun.value.model_registry_id,
      request_type: 'shadow_promotion',
      context_json: { shadow_run_id: shadowRun.value.id },
    })
    approval.value = await fetchApprovalRequest(created.id)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    creatingApproval.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page">
    <section class="hero-card">
      <div>
        <h2>Shadow Run Detail</h2>
        <p>Osservazioni candidate vs active, summary shadow e transizione verso approval-ready.</p>
      </div>
      <span class="muted-copy">{{ shadowRun?.status ?? 'loading' }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="panel">
      <h3>Record Observation</h3>
      <div class="form-grid">
        <input v-model="activeScore" class="text-input" type="number" step="0.01" placeholder="Active score" />
        <input v-model="candidateScore" class="text-input" type="number" step="0.01" placeholder="Candidate score" />
        <button class="primary-button" :disabled="observing" @click="handleObserve">
          {{ observing ? 'Saving...' : 'Record observation' }}
        </button>
      </div>
    </section>

    <ShadowRunCard :shadow-run="shadowRun" />

    <section class="panel">
      <div class="panel-head">
        <div>
          <h3>Approval Bridge</h3>
          <p>Crea una approval request quando il shadow run mostra evidenza sufficiente.</p>
        </div>
        <button class="secondary-button" :disabled="creatingApproval || !readyForApproval" @click="handleCreateApproval">
          {{ creatingApproval ? 'Creating...' : 'Create approval request' }}
        </button>
      </div>
      <ApprovalRequestCard v-if="approval" :approval-request="approval" />
      <p v-else class="muted-text">Nessuna approval request ancora collegata.</p>
    </section>

    <ShadowObservationTable :observations="observations" />
  </div>
</template>

<style scoped>
.page { display: grid; gap: 20px; }
.hero-card, .panel { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: var(--shadow); padding: 24px; }
.hero-card { display: flex; justify-content: space-between; gap: 20px; align-items: center; }
.hero-card h2, .hero-card p, .panel h3, .panel p { margin: 0; }
.hero-card p, .panel p, .muted-copy, .muted-text { color: var(--muted); }
.form-grid { display: grid; gap: 12px; grid-template-columns: 1fr 1fr auto; margin-top: 16px; }
.text-input { width: 100%; border-radius: 12px; border: 1px solid var(--border); padding: 12px 14px; }
.primary-button, .secondary-button { border: 0; border-radius: 12px; padding: 12px 16px; cursor: pointer; }
.primary-button { background: var(--primary); color: #fff; }
.secondary-button { background: var(--surface-soft); }
.panel-head { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; margin-bottom: 16px; }
.error-banner { margin: 0; padding: 12px 14px; border-radius: 12px; background: #ffe5e0; color: var(--danger); }
@media (max-width: 900px) { .hero-card, .panel-head { flex-direction: column; align-items: flex-start; } .form-grid { grid-template-columns: 1fr; } }
</style>
