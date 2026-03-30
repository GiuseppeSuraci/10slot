<script setup lang="ts">
import type { RollbackEventItem } from '../../../services/api'

defineProps<{
  events: RollbackEventItem[]
}>()
</script>

<template>
  <section class="panel">
    <h3>Rollback History</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Executed At</th>
            <th>From</th>
            <th>To</th>
            <th>Trigger</th>
            <th>Reason</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in events" :key="item.id">
            <td>{{ item.executed_at }}</td>
            <td>{{ item.from_model?.model_name ?? item.from_model_registry_id }}</td>
            <td>{{ item.to_model?.model_name ?? item.to_model_registry_id }}</td>
            <td>{{ item.trigger_type }}</td>
            <td>{{ item.rollback_reason }}</td>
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

h3 {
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
