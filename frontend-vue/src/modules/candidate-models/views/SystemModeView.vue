<script setup lang="ts">
import { onMounted, ref } from 'vue'

import SystemModeCard from '../components/SystemModeCard.vue'
import { fetchSystemMode, updateSystemMode, type SystemModeResponse } from '../../../services/api'

const loading = ref(false)
const saving = ref(false)
const error = ref<string | null>(null)
const systemMode = ref<SystemModeResponse | null>(null)

async function loadData() {
  loading.value = true
  error.value = null

  try {
    systemMode.value = await fetchSystemMode()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleModeChange(modeName: 'auto' | 'governed') {
  saving.value = true
  error.value = null

  try {
    systemMode.value = await updateSystemMode(modeName)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    saving.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page-grid">
    <section class="hero-card">
      <div>
        <h2>System Mode</h2>
        <p>Modalita operative esplicite del sistema e flag principali del workflow esteso.</p>
      </div>
      <span class="muted-copy">{{ loading ? 'Loading...' : `mode ${systemMode?.active_mode ?? 'n/d'}` }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <SystemModeCard :mode="systemMode" />

    <section class="panel">
      <h3>Mode Switch</h3>
      <div class="action-row">
        <button class="secondary-button" :disabled="saving" @click="handleModeChange('governed')">Set governed</button>
        <button class="primary-button" :disabled="saving" @click="handleModeChange('auto')">Set auto</button>
      </div>
    </section>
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
  align-items: center;
  gap: 20px;
}

.hero-card h2,
.hero-card p,
.panel h3 {
  margin: 0;
}

.muted-copy,
.hero-card p {
  color: var(--muted);
}

.action-row {
  display: flex;
  gap: 12px;
  margin-top: 16px;
  flex-wrap: wrap;
}

.primary-button,
.secondary-button {
  border: 0;
  border-radius: 12px;
  padding: 12px 16px;
  cursor: pointer;
}

.primary-button {
  background: var(--primary);
  color: #fff;
}

.secondary-button {
  background: var(--surface-soft);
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
