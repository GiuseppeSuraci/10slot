<script setup lang="ts">
import type { SourceGapReportItem } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

defineProps<{
  gap: SourceGapReportItem
}>()
</script>

<template>
  <article class="card">
    <strong>{{ formatDateTime(gap.gap_start_ts) }} → {{ formatDateTime(gap.gap_end_ts) }}</strong>
    <p>{{ gap.missing_draws_count }} draw mancanti su {{ gap.expected_draws_count }} attese.</p>
    <span>{{ gap.status }}</span>
  </article>
</template>

<style scoped>
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 16px; box-shadow: var(--shadow); }
.card p { margin: 8px 0; color: var(--muted); }
span { display: inline-flex; padding: 5px 10px; border-radius: 999px; background: var(--surface-soft); }
</style>
