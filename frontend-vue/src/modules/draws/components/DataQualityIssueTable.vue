<script setup lang="ts">
import type { DataQualityIssueItem } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

defineProps<{
  issues: DataQualityIssueItem[]
}>()
</script>

<template>
  <div class="table-card">
    <table>
      <thead>
        <tr>
          <th>Issue</th>
          <th>Severity</th>
          <th>Status</th>
          <th>Draw TS</th>
          <th>Summary</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="issue in issues" :key="issue.id">
          <td>{{ issue.issue_type }}</td>
          <td>{{ issue.severity }}</td>
          <td>{{ issue.status }}</td>
          <td>{{ issue.draw_ts ? formatDateTime(issue.draw_ts) : 'n/a' }}</td>
          <td>{{ issue.summary }}</td>
        </tr>
        <tr v-if="issues.length === 0">
          <td colspan="5" class="empty">Nessun problema aperto.</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.table-card { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: var(--shadow); padding: 24px; overflow-x: auto; }
table { width: 100%; border-collapse: collapse; min-width: 760px; }
th, td { text-align: left; padding: 12px 8px; border-bottom: 1px solid var(--border); }
th { color: var(--muted); font-size: 0.9rem; }
.empty { color: var(--muted); }
</style>
