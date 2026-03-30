<script setup lang="ts">
import type { ApprovalRequestItem } from '../../../services/api'

defineProps<{
  approvalRequest: ApprovalRequestItem
}>()
</script>

<template>
  <article class="card">
    <div class="head">
      <strong>{{ approvalRequest.model_registry?.model_name ?? approvalRequest.model_registry_id }}</strong>
      <span class="status">{{ approvalRequest.status }}</span>
    </div>
    <p>Tipo: {{ approvalRequest.request_type }}</p>
    <p>Requested at: {{ approvalRequest.requested_at }}</p>
    <p>Decision: {{ approvalRequest.decision_reason ?? 'n/d' }}</p>
  </article>
</template>

<style scoped>
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  box-shadow: var(--shadow);
  padding: 18px;
}

.head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
}

p {
  margin: 8px 0 0;
  color: var(--muted);
}

.status {
  font-weight: 700;
  color: var(--primary);
}
</style>
