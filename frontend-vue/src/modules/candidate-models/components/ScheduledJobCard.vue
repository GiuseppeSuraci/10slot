<script setup lang="ts">
import type { ScheduledJobItem } from '../../../services/api'

defineProps<{
  job: ScheduledJobItem
}>()
</script>

<template>
  <article class="job-card">
    <div class="job-head">
      <div>
        <h3>{{ job.title }}</h3>
        <p>{{ job.description ?? 'No description available.' }}</p>
      </div>
      <span class="job-toggle" :class="{ enabled: job.is_enabled }">{{ job.is_enabled ? 'enabled' : 'disabled' }}</span>
    </div>

    <div class="job-grid">
      <div>
        <strong>Key</strong>
        <span>{{ job.job_key }}</span>
      </div>
      <div>
        <strong>Schedule</strong>
        <span>{{ job.schedule_expression }}</span>
      </div>
      <div>
        <strong>Last run</strong>
        <span>{{ job.last_run_at ?? 'n/d' }}</span>
      </div>
      <div>
        <strong>Last status</strong>
        <span>{{ job.last_status ?? 'n/d' }}</span>
      </div>
    </div>
  </article>
</template>

<style scoped>
.job-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.job-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

.job-head h3,
.job-head p {
  margin: 0;
}

.job-head p,
.job-grid span {
  color: var(--muted);
}

.job-toggle {
  border-radius: 999px;
  padding: 8px 12px;
  background: rgba(229, 62, 62, 0.12);
  color: #9b2c2c;
  font-size: 0.85rem;
  font-weight: 700;
}

.job-toggle.enabled {
  background: rgba(56, 161, 105, 0.14);
  color: #1f6b44;
}

.job-grid {
  margin-top: 18px;
  display: grid;
  gap: 14px;
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.job-grid div {
  background: var(--surface-soft);
  border-radius: 14px;
  padding: 14px;
  display: grid;
  gap: 6px;
}

@media (max-width: 900px) {
  .job-head {
    flex-direction: column;
    align-items: flex-start;
  }

  .job-grid {
    grid-template-columns: 1fr;
  }
}
</style>
