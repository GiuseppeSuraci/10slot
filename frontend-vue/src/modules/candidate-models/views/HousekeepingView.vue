<script setup lang="ts">
import { onMounted, ref } from 'vue'

import HousekeepingRunTable from '../components/HousekeepingRunTable.vue'
import {
  fetchHousekeepingRuns,
  fetchPolicies,
  runHousekeepingNow,
  type HousekeepingRunItem,
} from '../../../services/api'

const loading = ref(false)
const running = ref(false)
const error = ref<string | null>(null)
const runs = ref<HousekeepingRunItem[]>([])
const housekeepingPolicies = ref<Record<string, number | string | boolean | null>>({})

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [runsResponse, policiesResponse] = await Promise.all([
      fetchHousekeepingRuns(),
      fetchPolicies(),
    ])

    runs.value = runsResponse.data
    housekeepingPolicies.value = policiesResponse.policies.housekeeping ?? {}
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleRunNow() {
  running.value = true
  error.value = null

  try {
    await runHousekeepingNow()
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    running.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page-grid">
    <section class="hero-card">
      <div>
        <h2>Housekeeping</h2>
        <p>Retention controllata per orchestration logs, monitor events e report non critici.</p>
      </div>
      <button class="primary-button" :disabled="running" @click="handleRunNow">
        {{ running ? 'Running...' : 'Run housekeeping now' }}
      </button>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="panel">
      <h3>Retention Policies</h3>
      <pre>{{ JSON.stringify(housekeepingPolicies, null, 2) }}</pre>
    </section>

    <HousekeepingRunTable :runs="runs" />
  </div>
</template>

<style scoped>
.page-grid {
  display: grid;
  gap: 20px;
}

.hero-card,
.panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.hero-card {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.hero-card h2,
.hero-card p,
.panel h3 {
  margin: 0;
}

.hero-card p {
  color: var(--muted);
}

.primary-button {
  border: 0;
  border-radius: 12px;
  padding: 12px 16px;
  background: var(--primary);
  color: #fff;
  cursor: pointer;
}

pre {
  margin: 16px 0 0;
  padding: 16px;
  border-radius: 14px;
  background: #f4f7fb;
  overflow-x: auto;
  white-space: pre-wrap;
  word-break: break-word;
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}

@media (max-width: 900px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
