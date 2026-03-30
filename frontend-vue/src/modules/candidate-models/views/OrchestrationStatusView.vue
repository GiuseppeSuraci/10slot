<script setup lang="ts">
import { onMounted, ref } from 'vue'

import ActiveModelCard from '../components/ActiveModelCard.vue'
import DriftAlertCard from '../components/DriftAlertCard.vue'
import OrchestrationRunCard from '../components/OrchestrationRunCard.vue'
import OrchestrationStepTable from '../components/OrchestrationStepTable.vue'
import SystemModeCard from '../components/SystemModeCard.vue'
import AutoActionTable from '../components/AutoActionTable.vue'
import {
  fetchOrchestrationStatus,
  runOrchestrationCycle,
  type OrchestrationStatusResponse,
} from '../../../services/api'

const loading = ref(false)
const running = ref(false)
const error = ref<string | null>(null)
const status = ref<OrchestrationStatusResponse | null>(null)

async function loadData() {
  loading.value = true
  error.value = null

  try {
    status.value = await fetchOrchestrationStatus()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleRunCycle() {
  running.value = true
  error.value = null

  try {
    await runOrchestrationCycle()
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
        <h2>Orchestration Overview</h2>
        <p>Vista operativa del ciclo continuo, stato del sistema, ultime auto-actions e alert recenti.</p>
      </div>
      <button class="primary-button" :disabled="running" @click="handleRunCycle">
        {{ running ? 'Running...' : 'Run cycle now' }}
      </button>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <SystemModeCard :mode="status?.system_mode ?? null" />
    <ActiveModelCard :active-model="status?.active_model ?? null" />
    <OrchestrationRunCard :run="status?.latest_orchestration_run ?? null" />
    <OrchestrationStepTable :steps="status?.latest_orchestration_run?.steps ?? []" />

    <DriftAlertCard v-if="status?.latest_drift_alert" :alert="status.latest_drift_alert" />

    <AutoActionTable :actions="status?.latest_auto_actions ?? []" />
  </div>
</template>

<style scoped>
.page-grid {
  display: grid;
  gap: 20px;
}

.hero-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
}

.hero-card h2,
.hero-card p {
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
