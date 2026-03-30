<script setup lang="ts">
import type { ShadowObservationItem } from '../../../services/api'

defineProps<{
  observations: ShadowObservationItem[]
}>()
</script>

<template>
  <section class="panel">
    <h3>Shadow Observations</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Observed At</th>
            <th>Draw</th>
            <th>Active Score</th>
            <th>Candidate Score</th>
            <th>Delta</th>
            <th>Winner</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in observations" :key="item.id">
            <td>{{ item.observed_at }}</td>
            <td>{{ item.observed_draw_id ?? 'n/d' }}</td>
            <td>{{ item.comparison_json?.active_score ?? 'n/d' }}</td>
            <td>{{ item.comparison_json?.candidate_score ?? 'n/d' }}</td>
            <td>{{ item.comparison_json?.delta ?? 'n/d' }}</td>
            <td>{{ item.comparison_json?.winner ?? 'n/d' }}</td>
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
