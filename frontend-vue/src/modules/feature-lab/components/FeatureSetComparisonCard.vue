<script setup lang="ts">
import type { FeatureSetComparison } from '../../../services/api'

defineProps<{
  comparison: FeatureSetComparison
}>()

function asArray(value: unknown): string {
  if (!Array.isArray(value)) {
    return 'n/d'
  }

  return value.length ? value.join(', ') : 'nessuno'
}
</script>

<template>
  <article class="comparison-card">
    <div class="header-row">
      <div>
        <h3>Feature Set Comparison</h3>
        <p>{{ comparison.comparison_scope }}</p>
      </div>
      <span class="metric-pill">
        {{ comparison.comparison_json.primary_feature_count ?? 'n/d' }} vs
        {{ comparison.comparison_json.secondary_feature_count ?? 'n/d' }}
      </span>
    </div>

    <div class="comparison-grid">
      <div>
        <span>Feature count</span>
        <strong>
          {{ comparison.comparison_json.primary_feature_count ?? 'n/d' }} /
          {{ comparison.comparison_json.secondary_feature_count ?? 'n/d' }}
        </strong>
      </div>
      <div>
        <span>Feature condivise</span>
        <strong>{{ comparison.comparison_json.shared_feature_count ?? 'n/d' }}</strong>
      </div>
      <div>
        <span>Null ratio delta</span>
        <strong>{{ comparison.comparison_json.null_ratio_delta ?? 'n/d' }}</strong>
      </div>
      <div>
        <span>Sparsity delta</span>
        <strong>{{ comparison.comparison_json.sparsity_delta ?? 'n/d' }}</strong>
      </div>
      <div>
        <span>Build completeness delta</span>
        <strong>{{ comparison.comparison_json.build_completeness_delta ?? 'n/d' }}</strong>
      </div>
      <div>
        <span>Gruppi aggiunti</span>
        <strong>{{ asArray(comparison.comparison_json.primary_group_coverage) }}</strong>
      </div>
    </div>

    <div class="list-block">
      <strong>Added features</strong>
      <p>{{ asArray(comparison.comparison_json.added_features) }}</p>
    </div>

    <div class="list-block">
      <strong>Removed features</strong>
      <p>{{ asArray(comparison.comparison_json.removed_features) }}</p>
    </div>
  </article>
</template>

<style scoped>
.comparison-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
  padding: 22px;
  display: grid;
  gap: 18px;
}

.header-row {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
}

.header-row h3,
.header-row p,
.list-block p {
  margin: 0;
}

.header-row p,
.list-block p,
.comparison-grid span {
  color: var(--muted);
}

.metric-pill {
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--primary-soft);
  color: var(--primary);
}

.comparison-grid {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
}

.comparison-grid div {
  background: var(--surface-soft);
  padding: 12px;
  border-radius: 14px;
  display: grid;
  gap: 4px;
}

.list-block {
  display: grid;
  gap: 6px;
}
</style>
