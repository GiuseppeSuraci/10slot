<script setup lang="ts">
import { onMounted, ref } from 'vue'

import ScheduledJobCard from '../components/ScheduledJobCard.vue'
import {
  fetchScheduledJobs,
  runScheduledJobNow,
  updateScheduledJob,
  type ScheduledJobItem,
} from '../../../services/api'

const loading = ref(false)
const error = ref<string | null>(null)
const jobs = ref<ScheduledJobItem[]>([])

async function loadData() {
  loading.value = true
  error.value = null

  try {
    jobs.value = (await fetchScheduledJobs()).data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function toggleJob(job: ScheduledJobItem) {
  try {
    await updateScheduledJob(job.job_key, {
      is_enabled: !job.is_enabled,
      schedule_expression: job.schedule_expression,
      title: job.title,
      description: job.description,
    })
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  }
}

async function runNow(jobKey: string) {
  try {
    await runScheduledJobNow(jobKey)
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page-grid">
    <section class="hero-card">
      <div>
        <h2>Scheduled Jobs</h2>
        <p>Registry dei job schedulati, enable/disable, schedule e trigger manuale immediato.</p>
      </div>
      <span class="muted-copy">{{ loading ? 'Loading...' : `${jobs.length} jobs` }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section v-for="job in jobs" :key="job.id" class="job-block">
      <ScheduledJobCard :job="job" />
      <div class="job-actions">
        <button class="secondary-button" @click="toggleJob(job)">
          {{ job.is_enabled ? 'Disable' : 'Enable' }}
        </button>
        <button class="primary-button" @click="runNow(job.job_key)">Run now</button>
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
.job-block {
  display: grid;
  gap: 14px;
}

.hero-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
  grid-template-columns: 1fr auto;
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

.job-actions {
  display: flex;
  gap: 12px;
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
    grid-template-columns: 1fr;
  }
}
</style>
