<script setup lang="ts">
import type { DataSourceItem } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

defineProps<{
  source: DataSourceItem
}>()

const emit = defineEmits<{
  healthCheck: [id: number]
  incrementalSync: [id: number]
  probeJson: [id: number]
  discoverProgressivi: [id: number]
}>()
</script>

<template>
  <article class="card">
    <div class="header">
      <div>
        <h3>{{ source.name }}</h3>
        <p>{{ source.code }} · {{ source.source_type }}</p>
      </div>
      <span class="badge">{{ source.latest_health?.status ?? 'unknown' }}</span>
    </div>

    <div class="badge-row">
      <span class="mini-badge">{{ source.source_type }}</span>
      <span class="mini-badge">{{ source.parser_status?.reliability_level ?? (source.parse_config?.reliability_level as string ?? 'n/a') }}</span>
      <span class="mini-badge">{{ source.parser_status?.parser_version ?? 'parser n/a' }}</span>
    </div>

    <dl class="grid">
      <div>
        <dt>Base URL</dt>
        <dd>{{ source.base_url ?? 'n/a' }}</dd>
      </div>
      <div>
        <dt>Ultimo sync</dt>
        <dd>{{ source.latest_sync?.started_at ? formatDateTime(source.latest_sync.started_at) : 'mai' }}</dd>
      </div>
      <div>
        <dt>Checkpoint</dt>
        <dd>{{ source.latest_checkpoint?.last_synced_ts ? formatDateTime(source.latest_checkpoint.last_synced_ts) : 'nessuno' }}</dd>
      </div>
      <div>
        <dt>Quality</dt>
        <dd>{{ source.latest_sync?.quality_score ?? 'n/a' }}</dd>
      </div>
      <div>
        <dt>Compatibility</dt>
        <dd>{{ source.parser_status?.compatibility_score ?? 'n/a' }}</dd>
      </div>
      <div>
        <dt>Last parse error</dt>
        <dd>{{ source.parser_status?.last_parse_error?.issue_type ?? 'none' }}</dd>
      </div>
    </dl>

    <div class="actions">
      <button type="button" @click="emit('healthCheck', source.id)">Health Check</button>
      <button type="button" @click="emit('probeJson', source.id)">Probe JSON Source</button>
      <button type="button" @click="emit('discoverProgressivi', source.id)">Discover Progressivi</button>
      <button type="button" class="primary" @click="emit('incrementalSync', source.id)">Incremental Sync</button>
    </div>
  </article>
</template>

<style scoped>
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 18px; padding: 20px; display: grid; gap: 16px; box-shadow: var(--shadow); }
.header { display: flex; justify-content: space-between; gap: 12px; }
.header h3 { margin: 0 0 4px; }
.header p { margin: 0; color: var(--muted); }
.badge { align-self: flex-start; padding: 6px 10px; border-radius: 999px; background: var(--surface-soft); }
.badge-row { display: flex; gap: 8px; flex-wrap: wrap; }
.mini-badge { padding: 5px 9px; border-radius: 999px; background: var(--surface-soft); color: var(--muted); font-size: 0.8rem; }
.grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; }
dt { color: var(--muted); font-size: 0.86rem; }
dd { margin: 4px 0 0; }
.actions { display: flex; gap: 12px; flex-wrap: wrap; }
button { border: 1px solid var(--border); background: white; border-radius: 12px; padding: 10px 14px; cursor: pointer; }
.primary { background: var(--primary); color: white; border-color: var(--primary); }
</style>
