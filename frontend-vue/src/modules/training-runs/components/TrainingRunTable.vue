<script setup lang="ts">
import type { TrainingRunItem } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

defineProps<{
  runs: TrainingRunItem[]
}>()

function metricValue(run: TrainingRunItem, key: string): string {
  const value = run.metrics?.[key]
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}
</script>

<template>
  <div class="table-card">
    <table>
      <thead>
        <tr>
          <th>Run</th>
          <th>Algorithm</th>
          <th>Feature Set</th>
          <th>Feature Build</th>
          <th>Train</th>
          <th>Validation</th>
          <th>Status</th>
          <th>Top 10</th>
          <th>Top 20</th>
          <th>Started</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="run in runs" :key="run.id">
          <td>{{ run.id.slice(0, 8) }}</td>
          <td>{{ run.algorithm }}</td>
          <td>{{ run.feature_set_version?.name ?? `#${run.feature_set_version_id}` }}</td>
          <td>{{ run.feature_build_run_id.slice(0, 8) }}</td>
          <td>{{ run.train_rows }}</td>
          <td>{{ run.validation_rows }}</td>
          <td><span class="status-pill">{{ run.status }}</span></td>
          <td>{{ metricValue(run, 'top_10_hit_rate') }}</td>
          <td>{{ metricValue(run, 'top_20_hit_rate') }}</td>
          <td>{{ formatDateTime(run.started_at) }}</td>
          <td><RouterLink class="detail-link" :to="`/training-runs/${run.id}`">Dettaglio</RouterLink></td>
        </tr>
        <tr v-if="runs.length === 0">
          <td colspan="11" class="empty-state">Nessun training run disponibile.</td>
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

.status-pill {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--primary-soft);
  color: var(--primary);
  font-size: 0.85rem;
}

.detail-link {
  color: var(--primary);
  font-weight: 600;
}

.empty-state {
  color: var(--muted);
}

@media (max-width: 900px) {
  table {
    min-width: 1100px;
  }
}
</style>
