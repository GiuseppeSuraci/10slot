<script setup lang="ts">
import type { ActiveMonitorEventItem } from '../../../services/api'

defineProps<{
  latestEvent: ActiveMonitorEventItem | null
  events: ActiveMonitorEventItem[]
}>()
</script>

<template>
  <section class="panel">
    <h3>Monitor Events</h3>
    <pre>{{ JSON.stringify(latestEvent ?? {}, null, 2) }}</pre>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Observed At</th>
            <th>Severity</th>
            <th>Type</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in events" :key="item.id">
            <td>{{ item.observed_at }}</td>
            <td>{{ item.severity }}</td>
            <td>{{ item.monitor_type }}</td>
            <td>{{ item.status }}</td>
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

pre {
  margin: 0 0 16px;
  padding: 16px;
  border-radius: 14px;
  background: #f4f7fb;
  overflow-x: auto;
  white-space: pre-wrap;
  word-break: break-word;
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
