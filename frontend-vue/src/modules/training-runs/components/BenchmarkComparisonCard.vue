<script setup lang="ts">
defineProps<{
  benchmarkMetrics: Record<string, unknown> | null
}>()
</script>

<template>
  <article class="comparison-card">
    <h3>Benchmark Comparison</h3>
    <div v-if="benchmarkMetrics" class="benchmark-grid">
      <div
        v-for="(payload, benchmarkCode) in benchmarkMetrics"
        :key="benchmarkCode"
        class="benchmark-item"
      >
        <strong>{{ benchmarkCode }}</strong>
        <pre>{{ JSON.stringify(payload, null, 2) }}</pre>
      </div>
    </div>
    <p v-else class="muted-text">Nessun benchmark disponibile.</p>
  </article>
</template>

<style scoped>
.comparison-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.benchmark-grid {
  display: grid;
  gap: 14px;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
}

.benchmark-item {
  border-radius: 14px;
  background: var(--surface-soft);
  padding: 14px;
}

.benchmark-item pre {
  margin: 8px 0 0;
  white-space: pre-wrap;
  word-break: break-word;
  font-size: 0.8rem;
}

.muted-text {
  color: var(--muted);
}
</style>
