<script setup lang="ts">
import type { BacktestRunItem } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

defineProps<{
  runs: BacktestRunItem[]
}>()

function metricValue(run: BacktestRunItem, key: string): string {
  const value = run.aggregate_metrics?.[key]
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}
</script>

<template>
  <div class="table-card">
    <table>
      <thead>
        <tr>
          <th>Run</th>
          <th>Feature Set</th>
          <th>Feature Build</th>
          <th>Strategy</th>
          <th>Status</th>
          <th>Windows</th>
          <th>Avg Top 10</th>
          <th>Avg Top 20</th>
          <th>Creato</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="run in runs" :key="run.id">
          <td>{{ run.id.slice(0, 8) }}</td>
          <td>{{ run.feature_set_version?.name ?? `#${run.feature_set_version_id}` }}</td>
          <td>{{ run.feature_build_run_id.slice(0, 8) }}</td>
          <td>{{ run.window_strategy }}</td>
          <td><span class="status-pill">{{ run.status }}</span></td>
          <td>{{ run.aggregate_metrics?.total_windows ?? 0 }}</td>
          <td>{{ metricValue(run, 'avg_hit_rate_top_10') }}</td>
          <td>{{ metricValue(run, 'avg_hit_rate_top_20') }}</td>
          <td>{{ formatDateTime(run.started_at) }}</td>
          <td><RouterLink class="detail-link" :to="`/backtest-runs/${run.id}`">Dettaglio</RouterLink></td>
        </tr>
        <tr v-if="runs.length === 0">
          <td colspan="10" class="empty-state">Nessun backtest run disponibile.</td>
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
    min-width: 1050px;
  }
}
</style>
