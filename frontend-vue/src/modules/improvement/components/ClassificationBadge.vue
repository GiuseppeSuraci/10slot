<script setup lang="ts">
const props = defineProps<{
  value: string
}>()

const colorMap: Record<string, string> = {
  stable_improvement: 'stable',
  noisy_improvement: 'noisy',
  no_meaningful_change: 'neutral',
  regression: 'regression',
}

const tone = colorMap[props.value] ?? 'neutral'
</script>

<template>
  <span class="badge" :class="tone">{{ value }}</span>
</template>

<style scoped>
.badge {
  display: inline-flex;
  align-items: center;
  padding: 6px 10px;
  border-radius: 999px;
  font-size: 0.82rem;
  font-weight: 700;
  text-transform: lowercase;
}

.stable {
  background: #dbf5e6;
  color: #1f7a45;
}

.noisy {
  background: #fff0d8;
  color: #9a6114;
}

.neutral {
  background: #eef2f7;
  color: #516072;
}

.regression {
  background: #ffe3e0;
  color: #b53d2e;
}
</style>
