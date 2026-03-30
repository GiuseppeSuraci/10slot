<script setup lang="ts">
import type { SourceSyncRunItem } from '../../../services/api'

defineProps<{
  runs: SourceSyncRunItem[]
}>()
</script>

<template>
  <div class="table-card">
    <table>
      <thead>
        <tr>
          <th>Run</th>
          <th>Tipo</th>
          <th>Status</th>
          <th>Fetched</th>
          <th>Inserted</th>
          <th>Rejected</th>
          <th>Duplicates</th>
          <th>Gaps</th>
          <th>Quality</th>
          <th>Searched Date</th>
          <th>Initial Prog.</th>
          <th>Final Attempted</th>
          <th>Stop Reason</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="run in runs" :key="run.id">
          <td>{{ run.id.slice(0, 8) }}</td>
          <td>{{ run.sync_type }}</td>
          <td>{{ run.status }}</td>
          <td>{{ run.fetched_count }}</td>
          <td>{{ run.inserted_count }}</td>
          <td>{{ run.rejected_count }}</td>
          <td>{{ run.duplicate_count }}</td>
          <td>{{ run.gap_count }}</td>
          <td>{{ run.quality_score ?? 'n/a' }}</td>
          <td>{{ run.meta?.searched_date ?? 'n/a' }}</td>
          <td>{{ run.meta?.initial_official_progressivo ?? 'n/a' }}</td>
          <td>{{ run.meta?.final_official_progressivo_attempted ?? 'n/a' }}</td>
          <td>{{ run.meta?.stop_reason ?? 'n/a' }}</td>
        </tr>
        <tr v-if="runs.length === 0">
          <td colspan="13" class="empty">Nessun sync run disponibile.</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.table-card { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: var(--shadow); padding: 24px; overflow-x: auto; }
table { width: 100%; border-collapse: collapse; min-width: 1260px; }
th, td { text-align: left; padding: 12px 8px; border-bottom: 1px solid var(--border); }
th { color: var(--muted); font-size: 0.9rem; }
.empty { color: var(--muted); }
</style>
