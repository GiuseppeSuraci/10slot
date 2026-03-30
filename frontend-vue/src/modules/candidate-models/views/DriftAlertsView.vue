<script setup lang="ts">
import { onMounted, ref } from 'vue'

import ActiveModelCard from '../components/ActiveModelCard.vue'
import DriftAlertCard from '../components/DriftAlertCard.vue'
import { analyzeActiveDrift, fetchActiveModel, fetchDriftAlerts, type ActiveModelRegistryItem, type DriftAlertItem } from '../../../services/api'

const loading = ref(false)
const analyzing = ref(false)
const error = ref<string | null>(null)
const activeModel = ref<ActiveModelRegistryItem | null>(null)
const alerts = ref<DriftAlertItem[]>([])

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [activeResponse, alertsResponse] = await Promise.all([
      fetchActiveModel(),
      fetchDriftAlerts(),
    ])

    activeModel.value = activeResponse
    alerts.value = alertsResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleAnalyze() {
  analyzing.value = true
  error.value = null

  try {
    await analyzeActiveDrift()
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    analyzing.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page-grid">
    <section class="hero-card">
      <div>
        <h2>Drift Alerts</h2>
        <p>Drift dashboard del modello active con alert persistiti, delta recenti e raccomandazioni operative.</p>
      </div>
      <button class="primary-button" :disabled="analyzing" @click="handleAnalyze">
        {{ analyzing ? 'Analyzing...' : 'Analyze active' }}
      </button>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <ActiveModelCard :active-model="activeModel" />

    <div class="alert-grid">
      <DriftAlertCard v-for="alert in alerts" :key="alert.id" :alert="alert" />
    </div>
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
  gap: 20px;
  align-items: center;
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

.alert-grid {
  display: grid;
  gap: 18px;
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
