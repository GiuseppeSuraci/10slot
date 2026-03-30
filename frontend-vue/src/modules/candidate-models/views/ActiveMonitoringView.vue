<script setup lang="ts">
import { onMounted, ref } from 'vue'

import ActiveModelCard from '../components/ActiveModelCard.vue'
import MonitorEventPanel from '../components/MonitorEventPanel.vue'
import RollbackHistoryTable from '../components/RollbackHistoryTable.vue'
import {
  createRollback,
  fetchActiveMonitoring,
  fetchActiveMonitoringEvents,
  fetchRollbackEvents,
  type ActiveMonitoringResponse,
  type ActiveMonitorEventItem,
  type RollbackEventItem,
} from '../../../services/api'

const loading = ref(false)
const rollingBack = ref(false)
const error = ref<string | null>(null)
const reason = ref('')
const monitoring = ref<ActiveMonitoringResponse | null>(null)
const monitorEvents = ref<ActiveMonitorEventItem[]>([])
const rollbackEvents = ref<RollbackEventItem[]>([])

async function loadData() {
  loading.value = true
  error.value = null
  try {
    const [monitoringResponse, monitorEventResponse, rollbackResponse] = await Promise.all([
      fetchActiveMonitoring(),
      fetchActiveMonitoringEvents(),
      fetchRollbackEvents(),
    ])
    monitoring.value = monitoringResponse
    monitorEvents.value = monitorEventResponse.data
    rollbackEvents.value = rollbackResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleRollback() {
  if (!reason.value.trim()) {
    error.value = 'La reason di rollback è obbligatoria.'
    return
  }

  rollingBack.value = true
  error.value = null
  try {
    await createRollback({ reason: reason.value.trim() })
    reason.value = ''
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    rollingBack.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page">
    <section class="hero-card">
      <div>
        <h2>Active Monitoring</h2>
        <p>Stato del modello active, ultimi monitor events e rollback assistito.</p>
      </div>
      <span class="muted-copy">{{ loading ? 'Loading...' : `${monitorEvents.length} monitor events` }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <ActiveModelCard :active-model="monitoring?.active_model ?? null" />

    <section class="panel">
      <h3>Manual Rollback</h3>
      <div class="form-grid">
        <input v-model="reason" class="text-input" type="text" placeholder="Motivazione rollback" />
        <button class="primary-button" :disabled="rollingBack" @click="handleRollback">
          {{ rollingBack ? 'Rolling back...' : 'Execute rollback' }}
        </button>
      </div>
    </section>

    <section class="panel">
      <h3>Monitoring Summary</h3>
      <pre>{{ JSON.stringify(monitoring?.monitor_health_summary ?? {}, null, 2) }}</pre>
    </section>

    <MonitorEventPanel :latest-event="monitoring?.latest_monitor_event ?? null" :events="monitorEvents" />
    <RollbackHistoryTable :events="rollbackEvents" />
  </div>
</template>

<style scoped>
.page { display: grid; gap: 20px; }
.hero-card, .panel { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: var(--shadow); padding: 24px; }
.hero-card { display: flex; justify-content: space-between; gap: 20px; align-items: center; }
.hero-card h2, .hero-card p, .panel h3 { margin: 0; }
.hero-card p, .muted-copy { color: var(--muted); }
.form-grid { display: grid; gap: 12px; grid-template-columns: 1fr auto; margin-top: 16px; }
.text-input { width: 100%; border-radius: 12px; border: 1px solid var(--border); padding: 12px 14px; }
.primary-button { border: 0; border-radius: 12px; padding: 12px 16px; background: var(--primary); color: #fff; cursor: pointer; }
pre { margin: 16px 0 0; padding: 16px; border-radius: 14px; background: #f4f7fb; overflow-x: auto; white-space: pre-wrap; word-break: break-word; }
.error-banner { margin: 0; padding: 12px 14px; border-radius: 12px; background: #ffe5e0; color: var(--danger); }
@media (max-width: 900px) { .hero-card { flex-direction: column; align-items: flex-start; } .form-grid { grid-template-columns: 1fr; } }
</style>
