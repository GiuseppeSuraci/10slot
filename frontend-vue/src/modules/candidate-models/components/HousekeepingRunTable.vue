<script setup lang="ts">
import type { HousekeepingRunItem } from '../../../services/api'

defineProps<{
  runs: HousekeepingRunItem[]
}>()
</script>

<template>
  <section class="panel">
    <h3>Housekeeping Runs</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Run type</th>
            <th>Status</th>
            <th>Started</th>
            <th>Finished</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="run in runs" :key="run.id">
            <td>{{ run.run_type }}</td>
            <td>{{ run.status }}</td>
            <td>{{ run.started_at }}</td>
            <td>{{ run.finished_at ?? 'n/d' }}</td>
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
