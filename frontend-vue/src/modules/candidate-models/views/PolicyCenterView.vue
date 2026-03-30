<script setup lang="ts">
import { onMounted, ref } from 'vue'

import PolicyRuleTable from '../components/PolicyRuleTable.vue'
import { fetchPolicies, updatePolicies } from '../../../services/api'

const loading = ref(false)
const saving = ref(false)
const error = ref<string | null>(null)
const policies = ref<Record<string, Record<string, number | string | boolean | null>>>({})
const draft = ref('{\n  "updates": [\n    {\n      "policy_group": "monitoring",\n      "policy_key": "drift_warning_delta_top20",\n      "policy_value": -0.03\n    }\n  ]\n}')

async function loadData() {
  loading.value = true
  error.value = null

  try {
    const response = await fetchPolicies()
    policies.value = response.policies
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleSave() {
  saving.value = true
  error.value = null

  try {
    const parsed = JSON.parse(draft.value) as { updates: Array<{ policy_group: string; policy_key: string; policy_value: unknown; description?: string | null }> }
    const response = await updatePolicies(parsed.updates)
    policies.value = response.policies
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'JSON non valido o errore API.'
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
        <h2>Policy Center</h2>
        <p>Centro unico per soglie, regole workflow e policy di monitoring aggiornabili e auditabili.</p>
      </div>
      <span class="muted-copy">{{ loading ? 'Loading...' : `${Object.keys(policies).length} groups` }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="panel">
      <h3>Update Policies</h3>
      <textarea v-model="draft" class="policy-editor" spellcheck="false" />
      <div class="action-row">
        <button class="secondary-button" @click="loadData">Refresh</button>
        <button class="primary-button" :disabled="saving" @click="handleSave">
          {{ saving ? 'Saving...' : 'Apply updates' }}
        </button>
      </div>
    </section>

    <PolicyRuleTable :policies="policies" />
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

.muted-copy,
.hero-card p {
  color: var(--muted);
}

.policy-editor {
  width: 100%;
  min-height: 220px;
  margin-top: 16px;
  border-radius: 16px;
  border: 1px solid var(--border);
  background: #f4f7fb;
  padding: 16px;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 0.9rem;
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
