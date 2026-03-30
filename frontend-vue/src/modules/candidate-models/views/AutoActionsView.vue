<script setup lang="ts">
import { onMounted, ref } from 'vue'

import AutoActionTable from '../components/AutoActionTable.vue'
import { fetchAutoActions, type AutoActionEventItem } from '../../../services/api'

const loading = ref(false)
const error = ref<string | null>(null)
const actions = ref<AutoActionEventItem[]>([])

async function loadData() {
  loading.value = true
  error.value = null

  try {
    actions.value = (await fetchAutoActions()).data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page-grid">
    <section class="hero-card">
      <div>
        <h2>Auto Actions</h2>
        <p>Eventi di auto-open, drift analysis, auto-promotion attempts e housekeeping tracciati dal sistema.</p>
      </div>
      <span class="muted-copy">{{ loading ? 'Loading...' : `${actions.length} events` }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <AutoActionTable :actions="actions" />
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

.hero-card p,
.muted-copy {
  color: var(--muted);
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
