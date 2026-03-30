<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  value: string | null | undefined
}>()

const normalized = computed(() => props.value ?? 'not_evaluated')

const label = computed(() => {
  const mapping: Record<string, string> = {
    promotable: 'Promotable',
    watchlist: 'Watchlist',
    not_promotable: 'Not Promotable',
    rejected: 'Rejected',
    not_evaluated: 'Not Evaluated',
  }

  return mapping[normalized.value] ?? normalized.value
})
</script>

<template>
  <span class="badge" :class="normalized">{{ label }}</span>
</template>

<style scoped>
.badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 0.8rem;
  font-weight: 700;
}

.promotable {
  background: #dff6e8;
  color: #12633d;
}

.watchlist {
  background: #fff1d8;
  color: #915e00;
}

.not_promotable,
.not_evaluated {
  background: #e8edf5;
  color: #465468;
}

.rejected {
  background: #ffe3de;
  color: #b43c2f;
}
</style>
