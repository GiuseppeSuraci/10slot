<script setup lang="ts">
defineProps<{
  rows: Array<Record<string, unknown>>
}>()
</script>

<template>
  <div class="table-shell">
    <table v-if="rows.length" class="comparison-table">
      <thead>
        <tr>
          <th>Run</th>
          <th>Algoritmo</th>
          <th>Feature set</th>
          <th>Score</th>
          <th>Top 20</th>
          <th>Benchmark delta</th>
          <th>Brier</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in rows" :key="String(row.training_run_id)">
          <td>{{ String(row.training_run_id).slice(0, 8) }}</td>
          <td>{{ row.algorithm_family ?? 'n/d' }}</td>
          <td>{{ row.feature_set_version_id ?? 'n/d' }}</td>
          <td>{{ typeof row.score === 'number' ? row.score.toFixed(3) : row.score ?? 'n/d' }}</td>
          <td>{{ typeof (row.metrics as Record<string, unknown>)?.top_20_hit_rate === 'number' ? ((row.metrics as Record<string, unknown>).top_20_hit_rate as number).toFixed(3) : 'n/d' }}</td>
          <td>{{ typeof (row.metrics as Record<string, unknown>)?.benchmark_avg_delta_top_20 === 'number' ? ((row.metrics as Record<string, unknown>).benchmark_avg_delta_top_20 as number).toFixed(3) : 'n/d' }}</td>
          <td>{{ typeof (row.metrics as Record<string, unknown>)?.brier_score === 'number' ? ((row.metrics as Record<string, unknown>).brier_score as number).toFixed(3) : 'n/d' }}</td>
        </tr>
      </tbody>
    </table>
    <div v-else class="empty-state">Nessun confronto disponibile.</div>
  </div>
</template>

<style scoped>
.table-shell {
  overflow-x: auto;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
}

.comparison-table {
  width: 100%;
  border-collapse: collapse;
}

.comparison-table th,
.comparison-table td {
  padding: 14px 16px;
  text-align: left;
  border-bottom: 1px solid var(--border);
}

.comparison-table th {
  color: var(--muted);
  font-size: 0.82rem;
  text-transform: uppercase;
}

.empty-state {
  padding: 18px;
  color: var(--muted);
}
</style>
