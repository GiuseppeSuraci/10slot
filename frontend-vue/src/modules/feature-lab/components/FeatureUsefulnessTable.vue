<script setup lang="ts">
import type { FeatureUsefulnessItem } from '../../../services/api'

defineProps<{
  items: FeatureUsefulnessItem[]
}>()

function formatMetric(value: number | null | undefined): string {
  if (value === null || value === undefined || Number.isNaN(value)) {
    return 'n/d'
  }

  return value.toFixed(3)
}
</script>

<template>
  <div class="table-shell">
    <table v-if="items.length" class="usefulness-table">
      <thead>
        <tr>
          <th>Feature</th>
          <th>Gruppo</th>
          <th>Usefulness</th>
          <th>Stability</th>
          <th>Redundancy</th>
          <th>Null ratio</th>
          <th>Recommendation</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in items" :key="item.id">
          <td>{{ item.feature_name }}</td>
          <td>{{ item.feature_group ?? 'n/d' }}</td>
          <td>{{ formatMetric(item.usefulness_score) }}</td>
          <td>{{ formatMetric(item.stability_score) }}</td>
          <td>{{ formatMetric(item.redundancy_score) }}</td>
          <td>{{ formatMetric(item.null_ratio) }}</td>
          <td><span class="pill">{{ item.recommendation ?? 'review' }}</span></td>
        </tr>
      </tbody>
    </table>
    <div v-else class="empty-state">
      Nessun item usefulness disponibile per questo run.
    </div>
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

.usefulness-table {
  width: 100%;
  border-collapse: collapse;
}

.usefulness-table th,
.usefulness-table td {
  padding: 14px 16px;
  text-align: left;
  border-bottom: 1px solid var(--border);
  white-space: nowrap;
}

.usefulness-table th {
  color: var(--muted);
  font-size: 0.82rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.pill {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--surface-soft);
}

.empty-state {
  padding: 18px;
  color: var(--muted);
}
</style>
