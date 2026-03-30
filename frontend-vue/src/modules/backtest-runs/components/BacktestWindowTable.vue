<script setup lang="ts">
import type { BacktestWindowItem } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

defineProps<{
  windows: BacktestWindowItem[]
}>()

function metricValue(window: BacktestWindowItem, key: string): string {
  const value = window.metrics?.[key]
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}
</script>

<template>
  <div class="table-card">
    <table>
      <thead>
        <tr>
          <th>Window</th>
          <th>Train End</th>
          <th>Test Start</th>
          <th>Train Draws</th>
          <th>Test Draws</th>
          <th>Top 10</th>
          <th>Top 20</th>
          <th>Delta Top 20</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="window in windows" :key="window.id">
          <td>{{ window.window_index }}</td>
          <td>{{ window.train_end_ts ? formatDateTime(window.train_end_ts) : 'n/d' }}</td>
          <td>{{ formatDateTime(window.test_start_ts) }}</td>
          <td>{{ window.train_draw_count }}</td>
          <td>{{ window.test_draw_count }}</td>
          <td>{{ metricValue(window, 'hit_rate_top_10') }}</td>
          <td>{{ metricValue(window, 'hit_rate_top_20') }}</td>
          <td>{{ metricValue(window, 'benchmark_delta_top_20') }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.table-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 20px;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  text-align: left;
  padding: 12px 8px;
  border-bottom: 1px solid var(--border);
}

th {
  color: var(--muted);
  font-size: 0.92rem;
}

@media (max-width: 900px) {
  table {
    min-width: 920px;
  }
}
</style>
