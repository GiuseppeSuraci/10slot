<script setup lang="ts">
import type { DataSourceHealthCheckItem } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

defineProps<{
  health: DataSourceHealthCheckItem | null
}>()
</script>

<template>
  <section class="panel">
    <h3>Source Health</h3>
    <p>Status: <strong>{{ health?.status ?? 'unknown' }}</strong></p>
    <p>Latency: <strong>{{ health?.latency_ms ?? 'n/a' }} ms</strong></p>
    <p>Parser: <strong>{{ (health?.details_json?.parser_version as string | undefined) ?? 'n/a' }}</strong></p>
    <p>Compatibility: <strong>{{ (health?.details_json?.compatibility_score as number | undefined) ?? 'n/a' }}</strong></p>
    <p>Checked at: <strong>{{ health?.checked_at ? formatDateTime(health.checked_at) : 'mai' }}</strong></p>
  </section>
</template>

<style scoped>
.panel { background: var(--surface); border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow); padding: 20px; }
.panel h3 { margin-top: 0; }
.panel p { margin: 10px 0 0; color: var(--muted); }
.panel strong { color: var(--foreground); }
</style>
