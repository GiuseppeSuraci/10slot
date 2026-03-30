<script setup lang="ts">
import CandidateStatusBadge from './CandidateStatusBadge.vue'
import type { CandidateDetailResponse } from '../../../services/api'

defineProps<{
  candidate: CandidateDetailResponse | null
}>()

function formatMetric(value: unknown): string {
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <div>
        <h3>Candidate Evaluation</h3>
        <p>Gate, score sintetici e motivazione della decisione.</p>
      </div>
      <CandidateStatusBadge :value="candidate?.candidate_evaluation?.evaluation_status" />
    </div>

    <div class="metric-grid">
      <article class="metric-card">
        <span class="label">Governance Score</span>
        <strong>{{ formatMetric(candidate?.candidate_evaluation?.governance_score) }}</strong>
      </article>
      <article class="metric-card">
        <span class="label">Promotable Score</span>
        <strong>{{ formatMetric(candidate?.candidate_evaluation?.promotable_score) }}</strong>
      </article>
      <article class="metric-card">
        <span class="label">Stability Score</span>
        <strong>{{ formatMetric(candidate?.candidate_evaluation?.stability_score) }}</strong>
      </article>
      <article class="metric-card">
        <span class="label">Confidence Score</span>
        <strong>{{ formatMetric(candidate?.candidate_evaluation?.confidence_score) }}</strong>
      </article>
    </div>

    <pre>{{ JSON.stringify({ decision_hint: candidate?.candidate_evaluation?.decision_hint, decision_reason: candidate?.candidate_evaluation?.decision_reason, gates: candidate?.gates_json, summary: candidate?.summary_json }, null, 2) }}</pre>
  </section>
</template>

<style scoped>
.panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.panel-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
  margin-bottom: 16px;
}

.panel-head h3,
.panel-head p {
  margin: 0;
}

.panel-head p,
.label {
  color: var(--muted);
}

.metric-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  margin-bottom: 16px;
}

.metric-card {
  padding: 16px;
  border-radius: 14px;
  background: var(--surface-soft);
}

.metric-card strong {
  display: block;
  margin-top: 6px;
  font-size: 1.1rem;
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

@media (max-width: 900px) {
  .panel-head {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
