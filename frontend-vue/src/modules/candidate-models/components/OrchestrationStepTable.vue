<script setup lang="ts">
import type { OrchestrationStepItem } from '../../../services/api'

defineProps<{
  steps: OrchestrationStepItem[]
}>()
</script>

<template>
  <section class="panel">
    <h3>Orchestration Steps</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Step</th>
            <th>Status</th>
            <th>Started</th>
            <th>Finished</th>
            <th>Error</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="step in steps" :key="step.id">
            <td>{{ step.step_key }}</td>
            <td>{{ step.status }}</td>
            <td>{{ step.started_at }}</td>
            <td>{{ step.finished_at ?? 'n/d' }}</td>
            <td>{{ step.error_message ?? 'n/d' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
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

.panel h3 {
  margin: 0 0 16px;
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
</style>
