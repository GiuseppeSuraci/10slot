<script setup lang="ts">
import type { DriftAlertItem } from '../../../services/api'

defineProps<{
  alert: DriftAlertItem
}>()
</script>

<template>
  <article class="drift-card" :class="alert.alert_level">
    <div class="drift-head">
      <div>
        <h3>{{ alert.alert_type }}</h3>
        <p>{{ alert.created_at }}</p>
      </div>
      <span class="level-badge">{{ alert.alert_level }}</span>
    </div>

    <div class="metric-grid">
      <div>
        <strong>Delta top 20</strong>
        <span>{{ alert.delta_json?.delta_top20 ?? 'n/d' }}</span>
      </div>
      <div>
        <strong>Delta benchmark</strong>
        <span>{{ alert.delta_json?.delta_benchmark_top20 ?? 'n/d' }}</span>
      </div>
      <div>
        <strong>Degradation</strong>
        <span>{{ alert.delta_json?.degradation_score ?? 'n/d' }}</span>
      </div>
    </div>

    <pre>{{ JSON.stringify(alert.recommendation_json ?? {}, null, 2) }}</pre>
  </article>
</template>

<style scoped>
.drift-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.drift-card.warning {
  border-color: rgba(214, 158, 46, 0.5);
}

.drift-card.critical {
  border-color: rgba(229, 62, 62, 0.45);
}

.drift-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: flex-start;
}

.drift-head h3,
.drift-head p {
  margin: 0;
}

.drift-head p {
  color: var(--muted);
}

.level-badge {
  border-radius: 999px;
  padding: 8px 12px;
  background: rgba(43, 108, 176, 0.12);
  color: #1d4f91;
  font-size: 0.82rem;
  font-weight: 700;
  text-transform: uppercase;
}

.metric-grid {
  margin-top: 18px;
  display: grid;
  gap: 14px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.metric-grid div {
  border-radius: 14px;
  background: var(--surface-soft);
  padding: 14px;
  display: grid;
  gap: 6px;
}

.metric-grid span {
  color: var(--muted);
}

pre {
  margin: 18px 0 0;
  padding: 16px;
  border-radius: 14px;
  background: #f4f7fb;
  overflow-x: auto;
  white-space: pre-wrap;
  word-break: break-word;
}

@media (max-width: 900px) {
  .drift-head {
    flex-direction: column;
  }

  .metric-grid {
    grid-template-columns: 1fr;
  }
}
</style>
