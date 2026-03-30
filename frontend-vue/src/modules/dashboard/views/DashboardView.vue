<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'

import { useAppStore } from '../../../stores/app'
import { formatDateTime } from '../../../utils/datetime'

const store = useAppStore()

onMounted(async () => {
  await store.loadDashboard()
})

const dependencyCards = computed(() => {
  const dependencies = store.dependencies?.dependencies ?? {}
  return Object.entries(dependencies).map(([name, value]) => ({
    name,
    value: value as Record<string, unknown>,
  }))
})

const apiHealthUrl = `${import.meta.env.VITE_API_BASE_URL}/health`
</script>

<template>
  <div class="dashboard">
    <div class="hero">
      <div>
        <h2>Stato piattaforma</h2>
        <p>
          Questa vista conferma che orchestrator, dipendenze e archivio draws sono raggiungibili
          dal frontend.
        </p>
      </div>
      <div class="hero-actions">
        <RouterLink class="secondary-link" to="/draws">Vai alle estrazioni</RouterLink>
        <RouterLink class="primary-link" to="/feature-lab">Apri Feature Lab</RouterLink>
        <RouterLink class="secondary-link" to="/training-runs">Apri Training Runs</RouterLink>
        <RouterLink class="secondary-link" to="/backtest-runs">Apri Backtest Runs</RouterLink>
      </div>
    </div>

    <p v-if="store.error" class="error-banner">{{ store.error }}</p>

    <div class="kpi-grid">
      <article class="card">
        <span class="label">Laravel API</span>
        <strong>{{ store.health?.status ?? 'loading' }}</strong>
      </article>
      <article class="card">
        <span class="label">Quant Service</span>
        <strong>{{ (store.dependencies?.dependencies?.quant_service as any)?.status ?? 'loading' }}</strong>
      </article>
      <article class="card">
        <span class="label">Draws Archiviate</span>
        <strong>{{ store.health?.draws_count ?? 0 }}</strong>
      </article>
      <article class="card">
        <span class="label">Ultimo refresh</span>
        <strong>{{ store.health?.timestamp ? formatDateTime(store.health.timestamp) : 'n/d' }}</strong>
      </article>
    </div>

    <div class="card">
      <h3>Dipendenze</h3>
      <div class="dependency-grid">
        <div v-for="dependency in dependencyCards" :key="dependency.name" class="dependency-item">
          <span>{{ dependency.name }}</span>
          <strong>{{ dependency.value.status ?? 'unknown' }}</strong>
        </div>
      </div>
    </div>

    <div class="card">
      <h3>Quick Links</h3>
      <div class="quick-links">
        <RouterLink to="/draws">Esplora le draws importate</RouterLink>
        <RouterLink to="/feature-lab">Apri Feature Lab</RouterLink>
        <RouterLink to="/training-runs">Apri Training Runs</RouterLink>
        <RouterLink to="/backtest-runs">Apri Backtest Runs</RouterLink>
        <a :href="apiHealthUrl" target="_blank" rel="noreferrer">Apri health API</a>
      </div>
    </div>
  </div>
</template>

<style scoped>
.dashboard {
  display: grid;
  gap: 20px;
}

.hero,
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.hero {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.hero h2,
.card h3 {
  margin-top: 0;
}

.hero p,
.label {
  color: var(--muted);
}

.primary-link {
  padding: 12px 16px;
  background: var(--primary);
  color: white;
  border-radius: 12px;
}

.secondary-link {
  padding: 12px 16px;
  background: var(--surface-soft);
  border-radius: 12px;
}

.kpi-grid,
.dependency-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
}

.dependency-item {
  padding: 14px;
  border-radius: 14px;
  background: var(--surface-soft);
  display: flex;
  justify-content: space-between;
  gap: 12px;
}

.quick-links {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
}

.hero-actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}

@media (max-width: 900px) {
  .hero {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
