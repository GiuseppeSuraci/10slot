<script setup lang="ts">
import type { AutoActionEventItem } from '../../../services/api'

defineProps<{
  actions: AutoActionEventItem[]
}>()
</script>

<template>
  <section class="panel">
    <h3>Auto Actions</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Type</th>
            <th>Status</th>
            <th>Model</th>
            <th>Reason</th>
            <th>Created</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="action in actions" :key="action.id">
            <td>{{ action.action_type }}</td>
            <td>{{ action.action_status }}</td>
            <td>{{ action.model_registry_id ?? 'n/d' }}</td>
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
