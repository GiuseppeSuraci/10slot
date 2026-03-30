<script setup lang="ts">
import { onMounted, ref } from 'vue'

import { createShadowRun, fetchCandidates, fetchShadowRuns, type CandidateListItem, type ShadowRunItem } from '../../../services/api'

const loading = ref(false)
const creating = ref(false)
const error = ref<string | null>(null)
const shadowRuns = ref<ShadowRunItem[]>([])
const candidates = ref<CandidateListItem[]>([])
const selectedModelId = ref('')
const reason = ref('')

async function loadData() {
  loading.value = true
  error.value = null
  try {
    const [shadowResponse, candidateResponse] = await Promise.all([
      fetchShadowRuns(),
      fetchCandidates(),
    ])
    shadowRuns.value = shadowResponse.data
    candidates.value = candidateResponse.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleCreate() {
  if (!selectedModelId.value) {
    error.value = 'Seleziona un candidato.'
    return
  }

  creating.value = true
  error.value = null
  try {
    await createShadowRun({
      model_registry_id: selectedModelId.value,
      reason: reason.value || null,
    })
    selectedModelId.value = ''
    reason.value = ''
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    creating.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page">
    <section class="hero-card">
      <div>
        <h2>Shadow Runs</h2>
        <p>Osservazione parallela dei candidati contro il modello active senza promozione immediata.</p>
      </div>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="panel">
      <h3>Create Shadow Run</h3>
      <div class="form-grid">
        <select v-model="selectedModelId" class="text-input">
          <option value="">Seleziona candidato</option>
          <option v-for="candidate in candidates" :key="candidate.model_registry_id" :value="candidate.model_registry_id">
            {{ candidate.model_name }} · {{ candidate.evaluation_status ?? 'not_evaluated' }}
          </option>
        </select>
        <input v-model="reason" class="text-input" type="text" placeholder="Motivazione shadow mode" />
        <button class="primary-button" :disabled="creating" @click="handleCreate">
          {{ creating ? 'Creating...' : 'Create shadow run' }}
        </button>
      </div>
    </section>

    <section class="panel">
      <h3>Shadow Run List</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Candidate</th>
              <th>Status</th>
              <th>Observations</th>
              <th>Decision Hint</th>
              <th>Active Linked</th>
              <th>Detail</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="run in shadowRuns" :key="run.id">
              <td>{{ run.model_registry?.model_name ?? run.model_registry_id }}</td>
              <td>{{ run.status }}</td>
              <td>{{ run.observations_count }}</td>
              <td>{{ run.decision_hint ?? 'n/d' }}</td>
              <td>{{ run.active_model_registry?.model_registry?.model_name ?? run.active_model_registry_id ?? 'n/d' }}</td>
              <td><RouterLink :to="`/shadow-runs/${run.id}`">Open detail</RouterLink></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<style scoped>
.page { display: grid; gap: 20px; }
.hero-card, .panel { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: var(--shadow); padding: 24px; }
.hero-card h2, .hero-card p, .panel h3 { margin: 0; }
.hero-card p { color: var(--muted); }
.form-grid { display: grid; gap: 12px; grid-template-columns: 1.2fr 1fr auto; margin-top: 16px; }
.text-input { width: 100%; border-radius: 12px; border: 1px solid var(--border); padding: 12px 14px; }
.primary-button { border: 0; border-radius: 12px; padding: 12px 16px; background: var(--primary); color: #fff; cursor: pointer; }
.table-wrap { overflow-x: auto; margin-top: 16px; }
table { width: 100%; border-collapse: collapse; }
th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid var(--border); }
th { color: var(--muted); font-weight: 600; }
.error-banner { margin: 0; padding: 12px 14px; border-radius: 12px; background: #ffe5e0; color: var(--danger); }
@media (max-width: 900px) { .form-grid { grid-template-columns: 1fr; } }
</style>
