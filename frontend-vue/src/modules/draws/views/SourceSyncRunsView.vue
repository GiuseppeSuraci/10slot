<script setup lang="ts">
import { onMounted, ref } from 'vue'

import SourceSyncRunTable from '../components/SourceSyncRunTable.vue'
import { fetchSourceSyncRuns, type SourceSyncRunItem } from '../../../services/api'

const runs = ref<SourceSyncRunItem[]>([])
const error = ref<string | null>(null)

onMounted(async () => {
  try {
    const response = await fetchSourceSyncRuns()
    runs.value = response.data
  } catch (loadError) {
    error.value = loadError instanceof Error ? loadError.message : 'Unable to load sync runs.'
  }
})
</script>

<template>
  <div class="page">
    <div class="header">
      <div>
        <h2>Source Sync Runs</h2>
        <p>Storico dei sync ufficiali e dei backfill con score qualità, duplicati e gap rilevati.</p>
      </div>
    </div>

    <p v-if="error" class="error">{{ error }}</p>
    <SourceSyncRunTable :runs="runs" />
  </div>
</template>

<style scoped>
.page { display: grid; gap: 20px; }
.header, .error { margin: 0; }
.header h2 { margin: 0 0 6px; }
.header p, .error { color: var(--muted); }
</style>
