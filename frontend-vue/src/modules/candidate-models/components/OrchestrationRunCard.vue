<script setup lang="ts">
import type { OrchestrationRunItem } from '../../../services/api'

defineProps<{
  run: OrchestrationRunItem | null
}>()
</script>

<template>
  <section class="run-card">
    <div class="run-head">
      <div>
        <h3>Latest Orchestration Run</h3>
        <p>Ultimo ciclo continuo registrato e suo stato finale.</p>
      </div>
      <span class="run-status">{{ run?.status ?? 'n/d' }}</span>
    </div>

    <div class="run-grid">
      <article>
        <strong>Type</strong>
        <span>{{ run?.orchestration_type ?? 'n/d' }}</span>
      </article>
      <article>
        <strong>Triggered by</strong>
        <span>{{ run?.triggered_by ?? 'n/d' }}</span>
      </article>
      <article>
        <strong>Started</strong>
        <span>{{ run?.started_at ?? 'n/d' }}</span>
      </article>
      <article>
        <strong>Finished</strong>
        <span>{{ run?.finished_at ?? 'n/d' }}</span>
      </article>
    </div>
  </section>
</template>

<style scoped>
.run-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.run-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: center;
}

.run-head h3,
.run-head p {
  margin: 0;
}

.run-head p,
.run-grid span {
  color: var(--muted);
}

.run-status {
  border-radius: 999px;
  padding: 8px 12px;
  background: rgba(43, 108, 176, 0.12);
  color: #1d4f91;
  font-size: 0.85rem;
  font-weight: 700;
  text-transform: uppercase;
}

.run-grid {
  margin-top: 18px;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.run-grid article {
  background: var(--surface-soft);
  border-radius: 14px;
  padding: 14px;
  display: grid;
  gap: 6px;
}

@media (max-width: 900px) {
  .run-head {
    flex-direction: column;
    align-items: flex-start;
  }

  .run-grid {
    grid-template-columns: 1fr;
  }
}
</style>
