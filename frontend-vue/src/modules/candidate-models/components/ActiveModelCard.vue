<script setup lang="ts">
import type { ActiveModelRegistryItem } from '../../../services/api'

defineProps<{
  activeModel: ActiveModelRegistryItem | null
}>()
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <div>
        <h3>Active Model</h3>
        <p>Un solo modello attivo alla volta, con baseline e motivazione della promozione.</p>
      </div>
      <span class="state-pill">{{ activeModel?.state ?? 'none' }}</span>
    </div>

    <template v-if="activeModel">
      <div class="metric-grid">
        <article class="metric-card">
          <span class="label">Model</span>
          <strong>{{ activeModel.model_registry?.model_name ?? activeModel.model_registry_id }}</strong>
        </article>
        <article class="metric-card">
          <span class="label">Version</span>
          <strong>{{ activeModel.model_registry?.model_version ?? 'n/d' }}</strong>
        </article>
        <article class="metric-card">
          <span class="label">Activated At</span>
          <strong>{{ activeModel.activated_at }}</strong>
        </article>
      </div>

      <pre>{{ JSON.stringify({ activation_reason: activeModel.activation_reason, baseline_metrics: activeModel.baseline_metrics_json, model_registry: activeModel.model_registry }, null, 2) }}</pre>
    </template>

    <p v-else class="muted-text">Nessun modello active al momento.</p>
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

.panel-head p,
.label,
.muted-text {
  color: var(--muted);
}

.state-pill {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: #dff6e8;
  color: #12633d;
  font-weight: 700;
}

.metric-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  margin-bottom: 16px;
}

.metric-card {
  padding: 16px;
  border-radius: 14px;
  background: var(--surface-soft);
}

.metric-card strong {
  display: block;
  margin-top: 6px;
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

@media (max-width: 900px) {
  .panel-head {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
