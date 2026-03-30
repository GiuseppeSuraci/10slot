<script setup lang="ts">
import type { CalibrationRunItem } from '../../../services/api'

defineProps<{
  calibration: CalibrationRunItem | null
}>()
</script>

<template>
  <article class="calibration-card">
    <h3>Calibration</h3>
    <div v-if="calibration" class="grid">
      <div>
        <span>Metodo</span>
        <strong>{{ calibration.calibration_method }}</strong>
      </div>
      <div>
        <span>Status</span>
        <strong>{{ calibration.status }}</strong>
      </div>
      <div>
        <span>Brier before</span>
        <strong>{{ calibration.metrics_before_json?.brier_score ?? 'n/d' }}</strong>
      </div>
      <div>
        <span>Brier after</span>
        <strong>{{ calibration.metrics_after_json?.brier_score ?? 'n/d' }}</strong>
      </div>
    </div>
    <p v-else class="muted-text">Nessuna calibration caricata.</p>
  </article>
</template>

<style scoped>
.calibration-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
  padding: 20px;
}

.calibration-card h3,
.muted-text {
  margin: 0;
}

.muted-text,
.grid span {
  color: var(--muted);
}

.grid {
  margin-top: 12px;
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
}

.grid div {
  display: grid;
  gap: 4px;
  padding: 12px;
  border-radius: 14px;
  background: var(--surface-soft);
}
</style>
