<script setup lang="ts">
import type { FeatureSet } from '../../../services/api'

defineProps<{
  featureSet: FeatureSet
  busy?: boolean
}>()

defineEmits<{
  build: []
}>()
</script>

<template>
  <article class="feature-card">
    <div class="header-row">
      <div>
        <h3>{{ featureSet.name }}</h3>
        <p>{{ featureSet.code }} · {{ featureSet.version }}</p>
      </div>
      <span class="status-pill">{{ featureSet.status }}</span>
    </div>

    <p class="description">{{ featureSet.description ?? 'Feature set baseline per numero 1..90.' }}</p>

    <div class="meta-grid">
      <div>
        <span class="meta-label">Point-in-time</span>
        <strong>{{ featureSet.point_in_time_safe ? 'safe' : 'review' }}</strong>
      </div>
      <div>
        <span class="meta-label">Feature</span>
        <strong>{{ featureSet.feature_schema?.feature_names?.length ?? 0 }}</strong>
      </div>
      <div>
        <span class="meta-label">Target</span>
        <strong>{{ featureSet.feature_schema?.target_names?.length ?? 0 }}</strong>
      </div>
    </div>

    <button class="primary-button" :disabled="busy" @click="$emit('build')">
      {{ busy ? 'Build in corso...' : 'Lancia build' }}
    </button>
  </article>
</template>

<style scoped>
.feature-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
  padding: 20px;
  display: grid;
  gap: 16px;
}

.header-row {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
}

.header-row h3,
.description,
.header-row p {
  margin: 0;
}

.header-row p,
.description,
.meta-label {
  color: var(--muted);
}

.meta-grid {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.meta-grid div {
  padding: 12px;
  border-radius: 14px;
  background: var(--surface-soft);
}

.meta-label {
  display: block;
  font-size: 0.84rem;
  margin-bottom: 4px;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--primary-soft);
  color: var(--primary);
  font-size: 0.85rem;
}

.primary-button {
  width: fit-content;
  padding: 11px 16px;
  border: 0;
  border-radius: 12px;
  background: var(--primary);
  color: #fff;
  cursor: pointer;
}

.primary-button:disabled {
  opacity: 0.65;
  cursor: wait;
}

@media (max-width: 720px) {
  .meta-grid {
    grid-template-columns: 1fr;
  }
}
</style>
