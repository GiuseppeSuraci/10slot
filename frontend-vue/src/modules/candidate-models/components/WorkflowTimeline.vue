<script setup lang="ts">
import type { PromotionWorkflowEventItem } from '../../../services/api'

defineProps<{
  events: PromotionWorkflowEventItem[]
}>()
</script>

<template>
  <section class="timeline-card">
    <div class="timeline-head">
      <h3>Workflow Timeline</h3>
      <span>{{ events.length }} events</span>
    </div>

    <div v-if="events.length === 0" class="empty-state">Nessun evento workflow registrato.</div>

    <div v-else class="timeline-list">
      <article v-for="event in events" :key="event.id" class="timeline-item">
        <div class="timeline-marker" />
        <div class="timeline-copy">
          <div class="timeline-row">
            <strong>{{ event.event_type }}</strong>
            <span>{{ event.created_at }}</span>
          </div>
          <p>{{ event.from_state ?? 'n/d' }} -> {{ event.to_state ?? 'n/d' }}</p>
          <small>{{ event.event_reason ?? 'No explicit reason provided.' }}</small>
        </div>
      </article>
    </div>
  </section>
</template>

<style scoped>
.timeline-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.timeline-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
}

.timeline-head h3,
.timeline-head span,
.timeline-row p,
.timeline-copy small {
  margin: 0;
}

.timeline-head span,
.timeline-copy small {
  color: var(--muted);
}

.timeline-list {
  display: grid;
  gap: 16px;
}

.timeline-item {
  display: grid;
  grid-template-columns: 18px 1fr;
  gap: 12px;
}

.timeline-marker {
  width: 12px;
  height: 12px;
  margin-top: 6px;
  border-radius: 999px;
  background: var(--primary);
  box-shadow: 0 0 0 4px rgba(43, 108, 176, 0.12);
}

.timeline-row {
  display: flex;
  justify-content: space-between;
  gap: 12px;
}

.timeline-copy p {
  margin: 4px 0;
  color: var(--muted);
}

.empty-state {
  color: var(--muted);
}

@media (max-width: 700px) {
  .timeline-row {
    flex-direction: column;
  }
}
</style>
