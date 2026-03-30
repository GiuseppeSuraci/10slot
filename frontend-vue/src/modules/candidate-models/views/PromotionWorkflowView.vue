<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import CandidateEvaluationCard from '../components/CandidateEvaluationCard.vue'
import WorkflowTimeline from '../components/WorkflowTimeline.vue'
import { fetchCandidate, fetchPromotionWorkflow, type CandidateDetailResponse, type PromotionWorkflowResponse } from '../../../services/api'

const route = useRoute()
const loading = ref(false)
const error = ref<string | null>(null)
const workflow = ref<PromotionWorkflowResponse | null>(null)
const candidate = ref<CandidateDetailResponse | null>(null)

const latestEvent = computed(() => {
  const events = workflow.value?.events ?? []
  return events[events.length - 1] ?? null
})

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [workflowResponse, candidateResponse] = await Promise.all([
      fetchPromotionWorkflow(route.params.id as string),
      fetchCandidate(route.params.id as string),
    ])

    workflow.value = workflowResponse
    candidate.value = candidateResponse
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page-grid">
    <section class="hero-card">
      <div>
        <h2>Promotion Workflow</h2>
        <p>Timeline completa del candidato: evaluation, shadow, approval, promotion readiness e active state.</p>
      </div>
      <span class="muted-copy">{{ loading ? 'Loading...' : `${workflow?.events.length ?? 0} events` }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <article class="summary-card">
        <h3>Current mode</h3>
        <p>{{ workflow?.system_mode.active_mode ?? 'n/d' }}</p>
      </article>
      <article class="summary-card">
        <h3>Latest event</h3>
        <p>{{ latestEvent?.event_type ?? 'n/d' }}</p>
      </article>
      <article class="summary-card">
        <h3>Decision hint</h3>
        <p>{{ candidate?.candidate_evaluation?.decision_hint ?? 'n/d' }}</p>
      </article>
    </section>

    <CandidateEvaluationCard :candidate="candidate" />
    <WorkflowTimeline :events="workflow?.events ?? []" />
  </div>
</template>

<style scoped>
.page-grid {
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
.hero-card p,
.summary-card h3,
.summary-card p {
  margin: 0;
}

.muted-copy,
.hero-card p {
  color: var(--muted);
}

.summary-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.summary-card p {
  margin-top: 8px;
  color: var(--muted);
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

  .summary-grid {
    grid-template-columns: 1fr;
  }
}
</style>
