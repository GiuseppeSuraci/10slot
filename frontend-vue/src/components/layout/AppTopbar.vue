<script setup lang="ts">
defineProps<{
  collapsed: boolean
}>()

defineEmits<{
  toggle: []
}>()
</script>

<template>
  <header class="topbar">
    <button class="toggle-button" type="button" @click="$emit('toggle')">
      {{ collapsed ? 'Apri menu' : 'Chiudi menu' }}
    </button>

    <div class="title-block">
      <h1>TenLotto 5M Quant Engine</h1>
      <p>Laboratorio quantitativo auditabile per il 10eLotto ogni 5 minuti.</p>
    </div>
  </header>
</template>

<style scoped>
.topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 20px 24px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
}

.toggle-button {
  border: 0;
  border-radius: 12px;
  background: var(--primary-soft);
  color: var(--primary);
  padding: 10px 14px;
  cursor: pointer;
}

.title-block h1 {
  margin: 0;
  font-size: 1.2rem;
}

.title-block p {
  margin: 4px 0 0;
  color: var(--muted);
}

@media (max-width: 900px) {
  .topbar {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
