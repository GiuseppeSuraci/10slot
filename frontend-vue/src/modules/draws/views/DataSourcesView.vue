<script setup lang="ts">
import { onMounted, ref } from 'vue'

import DataSourceCard from '../components/DataSourceCard.vue'
import SourceHealthPanel from '../components/SourceHealthPanel.vue'
import {
  createIncrementalSync,
  discoverProgressivi,
  fetchDataSources,
  probeJsonDataSource,
  runDataSourceHealthCheck,
  type DataSourceHealthCheckItem,
  type DataSourceItem,
} from '../../../services/api'

const sources = ref<DataSourceItem[]>([])
const latestHealth = ref<DataSourceHealthCheckItem | null>(null)
const error = ref<string | null>(null)
const actionMessage = ref<string | null>(null)

async function load(): Promise<void> {
  const response = await fetchDataSources()
  sources.value = response.data
  latestHealth.value = response.data[0]?.latest_health ?? null
}

async function healthCheck(id: number): Promise<void> {
  await runDataSourceHealthCheck(id)
  await load()
}

async function probeJson(id: number): Promise<void> {
  const response = await probeJsonDataSource(id)
  actionMessage.value = `Probe JSON completato: ${response.data.availability}, compatibility ${response.data.compatibility_score}. Progressivi sample: ${response.data.sample_progressivi_found.join(', ') || 'none'}`
  await load()
}

async function discover(id: number): Promise<void> {
  const today = new Date().toISOString().slice(0, 10)
  const response = await discoverProgressivi({ data_source_id: id, date: today })
  actionMessage.value = `Discover ${response.data.date}: validi ${response.data.valid_progressivi.join(', ') || 'none'}, stop=${response.data.stop_reason}`
}

async function incrementalSync(id: number): Promise<void> {
  await createIncrementalSync({ data_source_id: id })
  actionMessage.value = 'Incremental sync avviata.'
  await load()
}

onMounted(async () => {
  try {
    await load()
  } catch (loadError) {
    error.value = loadError instanceof Error ? loadError.message : 'Unable to load data sources.'
  }
})
</script>

<template>
  <div class="page">
    <div class="header">
      <div>
        <h2>Data Sources</h2>
        <p>Sorgenti registrate, stato health, checkpoint e accesso rapido ai sync incrementali.</p>
      </div>
      <SourceHealthPanel :health="latestHealth" />
    </div>

    <p v-if="error" class="error">{{ error }}</p>
    <p v-else-if="actionMessage" class="info">{{ actionMessage }}</p>

    <div class="grid">
      <DataSourceCard
        v-for="source in sources"
        :key="source.id"
        :source="source"
        @health-check="healthCheck"
        @probe-json="probeJson"
        @discover-progressivi="discover"
        @incremental-sync="incrementalSync"
      />
    </div>
  </div>
</template>

<style scoped>
.page { display: grid; gap: 20px; }
.header { display: grid; grid-template-columns: 1.6fr 1fr; gap: 20px; align-items: start; }
.header h2 { margin: 0 0 6px; }
.header p, .error, .info { margin: 0; color: var(--muted); }
.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px; }
@media (max-width: 900px) { .header { grid-template-columns: 1fr; } }
</style>
