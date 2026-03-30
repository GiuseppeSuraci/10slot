<script setup lang="ts">
import type { FeatureBuildRun } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

defineProps<{
  runs: FeatureBuildRun[]
}>()

function formatRatio(value: number | null): string {
  if (value === null || Number.isNaN(value)) {
    return 'n/d'
  }

  return `${(value * 100).toFixed(1)}%`
}
</script>

<template>
  <div class="table-card">
    <table>
      <thead>
        <tr>
          <th>Run</th>
          <th>Feature Set</th>
          <th>Status</th>
          <th>Draws</th>
          <th>Rows</th>
          <th>Completezza</th>
          <th>Creato</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="run in runs" :key="run.id">
          <td>{{ run.id.slice(0, 8) }}</td>
          <td>{{ run.feature_set_version?.name ?? `#${run.feature_set_version_id}` }}</td>
          <td><span class="status-pill">{{ run.status }}</span></td>
          <td>{{ run.total_draws_processed }}</td>
          <td>{{ run.total_rows_generated }}</td>
          <td>{{ formatRatio(run.completeness_ratio) }}</td>
          <td>{{ formatDateTime(run.created_at) }}</td>
          <td><RouterLink class="detail-link" :to="`/feature-build-runs/${run.id}`">Dettaglio</RouterLink></td>
        </tr>
        <tr v-if="runs.length === 0">
          <td colspan="8" class="empty-state">Nessun build run disponibile.</td>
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
    min-width: 920px;
  }
}
</style>
