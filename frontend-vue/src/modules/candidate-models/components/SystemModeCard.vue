<script setup lang="ts">
import type { SystemModeResponse } from '../../../services/api'

defineProps<{
  mode: SystemModeResponse | null
}>()
</script>

<template>
  <section class="mode-card">
    <div class="mode-head">
      <div>
        <h3>Current System Mode</h3>
        <p>Modalita operativa attiva e guard rail principali del workflow.</p>
      </div>
      <span class="mode-badge" :class="mode?.active_mode ?? 'unknown'">{{ mode?.active_mode ?? 'unknown' }}</span>
    </div>

    <p class="mode-description">{{ mode?.description ?? 'Nessuna descrizione disponibile.' }}</p>

    <div class="flag-grid">
      <article class="flag-item">
        <strong>Auto open approval</strong>
        <span>{{ mode?.flags.auto_open_approval_request ? 'enabled' : 'disabled' }}</span>
      </article>
      <article class="flag-item">
        <strong>Auto promote</strong>
        <span>{{ mode?.flags.auto_promote_when_ready ? 'enabled' : 'disabled' }}</span>
      </article>
      <article class="flag-item">
        <strong>Require approval</strong>
        <span>{{ mode?.flags.require_approval_for_promotion ? 'yes' : 'no' }}</span>
      </article>
    </div>
  </section>
</template>

<style scoped>
.mode-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.mode-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.mode-head h3,
.mode-head p,
.mode-description {
  margin: 0;
}

.mode-head p,
.mode-description {
  color: var(--muted);
}

.mode-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 8px 12px;
  font-size: 0.85rem;
  font-weight: 700;
  text-transform: uppercase;
}

.mode-badge.governed {
  background: rgba(66, 153, 225, 0.14);
  color: #1d4f91;
}

.mode-badge.auto {
  background: rgba(56, 161, 105, 0.14);
  color: #1f6b44;
}

.flag-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin-top: 18px;
}

.flag-item {
  border-radius: 14px;
  background: var(--surface-soft);
  padding: 14px;
  display: grid;
  gap: 6px;
}

.flag-item span {
  color: var(--muted);
}

@media (max-width: 900px) {
  .mode-head {
    flex-direction: column;
    align-items: flex-start;
  }

  .flag-grid {
    grid-template-columns: 1fr;
  }
}
</style>
