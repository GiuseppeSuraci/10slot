<script setup lang="ts">
defineProps<{
  title: string
  championLabel: string
  hint?: string
}>()
</script>

<template>
  <article class="champion-card">
    <span class="label">{{ title }}</span>
    <strong>{{ championLabel }}</strong>
    <p v-if="hint">{{ hint }}</p>
  </article>
</template>

<style scoped>
.champion-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
  padding: 20px;
  display: grid;
  gap: 8px;
}

.label,
p {
  color: var(--muted);
  margin: 0;
}
</style>
