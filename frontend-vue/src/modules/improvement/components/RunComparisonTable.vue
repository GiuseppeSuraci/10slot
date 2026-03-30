<script setup lang="ts">
import ClassificationBadge from './ClassificationBadge.vue'
import type { ImprovementEventItem } from '../../../services/api'

defineProps<{
  events: ImprovementEventItem[]
}>()

function deltaTop20(event: ImprovementEventItem): string {
  const deltaMetrics = event.summary_json?.delta_metrics as Record<string, unknown> | undefined
  const value = deltaMetrics?.delta_avg_hit_rate_top_20
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}

function confidenceValue(event: ImprovementEventItem): string {
  const value = event.summary_json?.confidence_score as unknown
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}
</script>

<template>
  <section class="table-card">
    <div class="table-head">
      <h3>Recent Improvement Events</h3>
      <p>Classificazione, significatività e delta essenziali per gli ultimi run analizzati.</p>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Current Run</th>
            <th>Previous Run</th>
            <th>Classification</th>
            <th>Significance</th>
            <th>Delta Top 20</th>
            <th>Confidence</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="event in events" :key="event.id">
            <td>{{ event.current_run_id.slice(0, 8) }}</td>
            <td>{{ event.previous_run_id ? event.previous_run_id.slice(0, 8) : 'n/d' }}</td>
            <td><ClassificationBadge :value="event.event_type" /></td>
            <td>{{ event.significance }}</td>
            <td>{{ deltaTop20(event) }}</td>
            <td>{{ confidenceValue(event) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<style scoped>
.table-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.table-head {
  margin-bottom: 18px;
}

.table-head h3,
.table-head p {
  margin: 0;
}

.table-head p {
  margin-top: 6px;
  color: var(--muted);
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
  padding: 12px 8px;
  border-bottom: 1px solid var(--border);
}

@media (max-width: 900px) {
  table {
    min-width: 840px;
  }
}
</style>
