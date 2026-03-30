<script setup lang="ts">
import type { ShadowRunItem } from '../../../services/api'

defineProps<{
  shadowRun: ShadowRunItem | null
}>()
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <div>
        <h3>Shadow Run Summary</h3>
        <p>Confronto candidato vs active senza alterare il modello attivo.</p>
      </div>
      <span class="state-pill">{{ shadowRun?.status ?? 'n/d' }}</span>
    </div>

    <pre>{{ JSON.stringify({ decision_hint: shadowRun?.decision_hint, performance_summary: shadowRun?.performance_summary_json, benchmark_comparison: shadowRun?.benchmark_comparison_json }, null, 2) }}</pre>
  </section>
</template>

<style scoped>
.panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.panel-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
  margin-bottom: 16px;
}

.panel-head h3,
.panel-head p {
  margin: 0;
}

.panel-head p {
  color: var(--muted);
}

.state-pill {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--surface-soft);
  color: var(--primary);
  font-weight: 700;
}

pre {
  margin: 0;
  padding: 16px;
  border-radius: 14px;
  background: #f4f7fb;
  overflow-x: auto;
  white-space: pre-wrap;
  word-break: break-word;
}
</style>
