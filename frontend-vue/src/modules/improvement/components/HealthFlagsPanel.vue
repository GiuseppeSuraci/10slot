<script setup lang="ts">
defineProps<{
  flags: string[]
}>()
</script>

<template>
  <section class="panel">
    <h3>Health Flags</h3>
    <div v-if="flags.length > 0" class="flag-list">
      <span v-for="flag in flags" :key="flag" class="flag">{{ flag }}</span>
    </div>
    <p v-else class="muted-text">Nessun health flag registrato.</p>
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

.panel h3,
.muted-text {
  margin: 0;
}

.flag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.flag {
  display: inline-flex;
  padding: 8px 12px;
  border-radius: 999px;
  background: #eef4fb;
  color: #34506a;
  font-size: 0.85rem;
}

.muted-text {
  color: var(--muted);
}
</style>
