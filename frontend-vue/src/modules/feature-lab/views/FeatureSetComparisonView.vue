<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import FeatureGroupSummaryCard from '../components/FeatureGroupSummaryCard.vue'
import FeatureSetComparisonCard from '../components/FeatureSetComparisonCard.vue'
import { fetchFeatureSetComparison, type FeatureSetComparison } from '../../../services/api'

const route = useRoute()
const loading = ref(false)
const error = ref<string | null>(null)
const comparison = ref<FeatureSetComparison | null>(null)

const cards = computed(() => {
  const data = comparison.value?.comparison_json ?? {}

  return [
    {
      title: 'Schema Delta',
      items: [
        { label: 'Primary count', value: Number(data.primary_feature_count ?? 0) },
        { label: 'Secondary count', value: Number(data.secondary_feature_count ?? 0) },
        { label: 'Shared', value: Number(data.shared_feature_count ?? 0) },
        { label: 'Null delta', value: String(data.null_ratio_delta ?? 'n/d') },
      ],
    },
    {
      title: 'Build Signals',
      items: [
        { label: 'Sparsity delta', value: String(data.sparsity_delta ?? 'n/d') },
        { label: 'Completeness delta', value: String(data.build_completeness_delta ?? 'n/d') },
        { label: 'Primary groups', value: Array.isArray(data.primary_group_coverage) ? data.primary_group_coverage.length : 0 },
        { label: 'Secondary groups', value: Array.isArray(data.secondary_group_coverage) ? data.secondary_group_coverage.length : 0 },
      ],
    },
  ]
})

async function loadData() {
  loading.value = true
  error.value = null

  try {
    comparison.value = await fetchFeatureSetComparison(String(route.params.id))
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page">
    <section class="hero-card">
      <div>
        <h2>Feature Set Comparison</h2>
        <p>
          Confronto strutturato tra feature set versionati, con schema delta, coverage dei gruppi e
          segnali di completezza.
        </p>
      </div>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid" v-if="comparison">
      <FeatureGroupSummaryCard
        v-for="card in cards"
        :key="card.title"
        :title="card.title"
        :items="card.items"
      />
    </section>

    <FeatureSetComparisonCard v-if="comparison" :comparison="comparison" />
    <div v-else-if="!loading" class="empty-card">Nessun confronto disponibile.</div>
  </div>
</template>

<style scoped>
.page {
  display: grid;
  gap: 20px;
}

.hero-card,
.empty-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.hero-card h2,
.hero-card p {
  margin: 0;
}

.hero-card p,
.empty-card {
  color: var(--muted);
}

.summary-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}
</style>
