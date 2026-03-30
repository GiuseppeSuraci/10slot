<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import ClassificationBadge from '../components/ClassificationBadge.vue'
import HealthFlagsPanel from '../components/HealthFlagsPanel.vue'
import ImprovementSummaryCard from '../components/ImprovementSummaryCard.vue'
import { fetchRunComparison, type RunComparisonItem } from '../../../services/api'

const route = useRoute()
const loading = ref(false)
const error = ref<string | null>(null)
const comparison = ref<RunComparisonItem | null>(null)

const healthFlags = computed(() => {
  const flags = comparison.value?.comparison_json?.health_flags
  return Array.isArray(flags) ? flags : []
})

function metricValue(key: string): string {
  const deltaMetrics = comparison.value?.comparison_json?.delta_metrics as Record<string, unknown> | undefined
  const value = deltaMetrics?.[key]
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}

function stabilityScoreValue(): string {
  const stability = comparison.value?.comparison_json?.stability as Record<string, unknown> | undefined
  const value = stability?.stability_score
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}

function confidenceScoreValue(): string {
  const value = comparison.value?.comparison_json?.confidence_score as unknown
  return typeof value === 'number' ? value.toFixed(3) : 'n/d'
}

async function loadData() {
  loading.value = true
  error.value = null
  try {
    comparison.value = await fetchRunComparison(route.params.id as string)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="comparison-page">
    <section class="hero-card">
      <div>
        <h2>Run Comparison</h2>
        <p>Confronto esplicito tra run di backtest, con delta metriche, stabilità e confidence score.</p>
      </div>
      <ClassificationBadge v-if="comparison?.comparison_json?.classification" :value="String(comparison.comparison_json.classification)" />
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <ImprovementSummaryCard title="Primary Run" :value="comparison?.primary_run_id.slice(0, 8) ?? 'n/d'" />
      <ImprovementSummaryCard title="Secondary Run" :value="comparison?.secondary_run_id ? comparison.secondary_run_id.slice(0, 8) : 'n/d'" />
      <ImprovementSummaryCard title="Significance" :value="String(comparison?.comparison_json?.significance ?? 'n/d')" />
      <ImprovementSummaryCard title="Stability Score" :value="stabilityScoreValue()" />
      <ImprovementSummaryCard title="Confidence Score" :value="confidenceScoreValue()" />
      <ImprovementSummaryCard title="Scope" :value="comparison?.comparison_scope ?? 'n/d'" />
    </section>

    <section class="panel">
      <h3>Delta Metrics</h3>
      <div class="summary-grid compact">
        <ImprovementSummaryCard title="Delta hit top 10" :value="metricValue('delta_avg_hit_rate_top_10')" />
        <ImprovementSummaryCard title="Delta hit top 20" :value="metricValue('delta_avg_hit_rate_top_20')" />
        <ImprovementSummaryCard title="Delta precision top 10" :value="metricValue('delta_avg_precision_top_10')" />
        <ImprovementSummaryCard title="Delta precision top 20" :value="metricValue('delta_avg_precision_top_20')" />
        <ImprovementSummaryCard title="Delta benchmark top 10" :value="metricValue('delta_benchmark_avg_top_10')" />
        <ImprovementSummaryCard title="Delta benchmark top 20" :value="metricValue('delta_benchmark_avg_top_20')" />
      </div>
    </section>

    <section class="panel">
      <h3>Full Comparison Payload</h3>
      <pre>{{ JSON.stringify(comparison?.comparison_json ?? {}, null, 2) }}</pre>
    </section>

    <HealthFlagsPanel :flags="healthFlags" />
  </div>
</template>

<style scoped>
.comparison-page {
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

.hero-card p {
  color: var(--muted);
}

.summary-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
}

.compact {
  margin-top: 16px;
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
