<script setup lang="ts">
import { onMounted, ref } from 'vue'

import ActiveModelCard from '../components/ActiveModelCard.vue'
import GovernanceActionTable from '../components/GovernanceActionTable.vue'
import {
  fetchActiveModel,
  fetchActiveModelHistory,
  fetchGovernanceActions,
  fetchGovernanceSettings,
  promoteActiveModel,
  type ActiveModelRegistryItem,
  type GovernanceActionItem,
} from '../../../services/api'

const loading = ref(false)
const promoting = ref(false)
const error = ref<string | null>(null)
const activeModel = ref<ActiveModelRegistryItem | null>(null)
const history = ref<ActiveModelRegistryItem[]>([])
const actions = ref<GovernanceActionItem[]>([])
const settings = ref<Record<string, unknown>>({})
const modelRegistryId = ref('')
const force = ref(false)
const reason = ref('')

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const [activeResponse, historyResponse, actionResponse, settingsResponse] = await Promise.all([
      fetchActiveModel(),
      fetchActiveModelHistory(),
      fetchGovernanceActions(),
      fetchGovernanceSettings(),
    ])

    activeModel.value = activeResponse
    history.value = historyResponse.data
    actions.value = actionResponse.data
    settings.value = settingsResponse.settings
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handlePromote() {
  if (!modelRegistryId.value.trim()) {
    error.value = 'Inserisci un model_registry_id valido.'
    return
  }

  promoting.value = true
  error.value = null

  try {
    await promoteActiveModel({
      model_registry_id: modelRegistryId.value.trim(),
      force: force.value,
      reason: reason.value.trim() || null,
    })

    modelRegistryId.value = ''
    reason.value = ''
    force.value = false
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    promoting.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="active-page">
    <section class="hero-card">
      <div>
        <h2>Active Model Center</h2>
        <p>Centro operativo per il modello active corrente, storico promozioni e azioni di governance.</p>
      </div>
      <span class="muted-copy">{{ loading ? 'Loading...' : `${history.length} entries in history` }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <ActiveModelCard :active-model="activeModel" />

    <section class="panel">
      <h3>Manual Promotion</h3>
      <div class="promotion-grid">
        <input v-model="modelRegistryId" class="text-input" type="text" placeholder="model_registry_id" />
        <label class="force-toggle">
          <input v-model="force" type="checkbox" />
          <span>Force</span>
        </label>
        <input v-model="reason" class="text-input" type="text" placeholder="Motivazione promozione o override" />
        <button class="primary-button" :disabled="promoting" @click="handlePromote">
          {{ promoting ? 'Promoting...' : 'Promote model' }}
        </button>
      </div>
    </section>

    <section class="panel">
      <h3>Governance Thresholds</h3>
      <pre>{{ JSON.stringify(settings, null, 2) }}</pre>
    </section>

    <section class="panel">
      <h3>Active Model History</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>State</th>
              <th>Model</th>
              <th>Activated At</th>
              <th>Deactivated At</th>
              <th>Reason</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="entry in history" :key="entry.id">
              <td>{{ entry.state }}</td>
              <td>{{ entry.model_registry?.model_name ?? entry.model_registry_id }}</td>
              <td>{{ entry.activated_at }}</td>
              <td>{{ entry.deactivated_at ?? 'n/d' }}</td>
              <td>{{ entry.activation_reason }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <GovernanceActionTable :actions="actions" />
  </div>
</template>

<style scoped>
.active-page {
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

.hero-card p,
.muted-copy {
  color: var(--muted);
}

.promotion-grid {
  display: grid;
  gap: 12px;
  grid-template-columns: 1.2fr auto 1.5fr auto;
  align-items: center;
  margin-top: 16px;
}

.text-input {
  width: 100%;
  border-radius: 12px;
  border: 1px solid var(--border);
  padding: 12px 14px;
}

.force-toggle {
  display: inline-flex;
  gap: 8px;
  align-items: center;
}

.primary-button {
  border: 0;
  border-radius: 12px;
  padding: 12px 16px;
  background: var(--primary);
  color: #fff;
  cursor: pointer;
}

.table-wrap {
  overflow-x: auto;
  margin-top: 16px;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  text-align: left;
  padding: 12px 10px;
  border-bottom: 1px solid var(--border);
}

th {
  color: var(--muted);
  font-weight: 600;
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

  .promotion-grid {
    grid-template-columns: 1fr;
  }
}
</style>
