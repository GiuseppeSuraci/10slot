<script setup lang="ts">
import type { GovernanceActionItem } from '../../../services/api'

defineProps<{
  actions: GovernanceActionItem[]
}>()
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <div>
        <h3>Governance Actions</h3>
        <p>Audit operativo delle evaluation, promotion e retirement.</p>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Action</th>
            <th>Model</th>
            <th>Reason</th>
            <th>Created At</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="action in actions" :key="action.id">
            <td>{{ action.action_type }}</td>
            <td>{{ action.model_registry?.model_name ?? action.model_registry_id }}</td>
            <td>{{ action.reason ?? 'n/d' }}</td>
            <td>{{ action.created_at }}</td>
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

.panel-head h3,
.panel-head p {
  margin: 0;
}

.panel-head p {
  color: var(--muted);
  margin-top: 4px;
}

.table-wrap {
  overflow-x: auto;
  margin-top: 16px;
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
