<script setup lang="ts">
defineProps<{
  title: string
  items: Array<{ label: string; value: string | number }>
}>()
</script>

<template>
  <article class="summary-card">
    <h3>{{ title }}</h3>
    <div class="summary-grid">
      <div v-for="item in items" :key="item.label" class="summary-item">
        <span>{{ item.label }}</span>
        <strong>{{ item.value }}</strong>
      </div>
    </div>
  </article>
</template>

<style scoped>
.summary-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
  padding: 20px;
}

.summary-card h3 {
  margin: 0 0 14px;
}

.summary-grid {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
}

.summary-item {
  padding: 12px;
  border-radius: 14px;
  background: var(--surface-soft);
  display: grid;
  gap: 4px;
}

.summary-item span {
  color: var(--muted);
  font-size: 0.84rem;
}
</style>
