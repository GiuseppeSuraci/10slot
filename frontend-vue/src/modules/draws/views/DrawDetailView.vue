<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import { fetchDraw, type DrawDetailItem } from '../../../services/api'
import { formatDateTime } from '../../../utils/datetime'

const route = useRoute()
const loading = ref(false)
const error = ref<string | null>(null)
const draw = ref<DrawDetailItem | null>(null)

const orderedNumbers = computed(() =>
  [...(draw.value?.numbers ?? [])]
    .filter((item) => (item.number_group ?? 'main') === 'main')
    .sort((left, right) => left.position - right.position),
)
const overtimeNumberItems = computed(() =>
  [...(draw.value?.numbers ?? [])]
    .filter((item) => item.number_group === 'overtime')
    .sort((left, right) => left.position - right.position),
)

const sortedNumbers = computed(() => draw.value?.numbers_sorted_json ?? [])
const sourcePayload = computed(() => draw.value?.source_payload_json ?? {})
const extraNumbers = computed(() => {
  const payload = sourcePayload.value
  const candidates = payload.extra_numbers ?? payload.extraNumbers ?? payload.numero_extra ?? payload.numeri_extra

  return Array.isArray(candidates) ? candidates.map((value) => Number(value)).filter((value) => Number.isFinite(value)) : []
})
const goldNumber = computed(() => {
  const payload = sourcePayload.value
  const value = payload.gold_number ?? payload.goldNumber ?? payload.numeroSpeciale ?? payload.numero_oro ?? payload.oro

  return typeof value === 'number' ? value : (typeof value === 'string' ? Number(value) : null)
})
const doubleGoldNumbers = computed(() => {
  const payload = sourcePayload.value
  const candidates = payload.double_gold_numbers
    ?? payload.double_gold_number
    ?? payload.doubleGoldNumbers
    ?? payload.doppioNumeroSpeciale
    ?? payload.doppio_oro
    ?? payload.numeri_doppio_oro
    ?? payload.numero_doppio_oro

  if (Array.isArray(candidates)) {
    return candidates.map((value) => Number(value)).filter((value) => Number.isFinite(value))
  }

  const value = typeof candidates === 'number' ? candidates : (typeof candidates === 'string' ? Number(candidates) : null)

  return value === null || Number.isNaN(value) ? [] : [value]
})
const gongNumber = computed(() => {
  const payload = sourcePayload.value
  const value = payload.gong_number ?? payload.numeroGongEstratto

  return typeof value === 'number' ? value : (typeof value === 'string' ? Number(value) : null)
})
const isSpecialContest = computed(() => {
  const payload = sourcePayload.value
  const value = payload.is_special_contest ?? payload.concorsoSpeciale ?? false

  return Boolean(value)
})

async function loadDetail() {
  loading.value = true
  error.value = null

  try {
    draw.value = await fetchDraw(route.params.id as string)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

onMounted(loadDetail)
</script>

<template>
  <div class="detail-page">
    <section class="hero-card">
      <div>
        <h2>Dettaglio estrazione</h2>
        <p>Vista completa dell’estrazione, con numeri, sorgente e metadata di ingestione.</p>
      </div>
      <span class="status-pill">{{ draw?.validation_status ?? 'loading' }}</span>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="summary-grid">
      <article class="summary-card">
        <span>ID</span>
        <strong>{{ draw?.id ?? 'n/d' }}</strong>
      </article>
      <article class="summary-card">
        <span>Draw TS</span>
        <strong>{{ draw ? formatDateTime(draw.draw_ts) : 'n/d' }}</strong>
      </article>
      <article class="summary-card">
        <span>Count</span>
        <strong>{{ draw?.numbers_count ?? 'n/d' }}</strong>
      </article>
      <article class="summary-card">
        <span>Official Progressivo</span>
        <strong>{{ draw?.official_progressivo_giornaliero ?? 'n/d' }}</strong>
      </article>
      <article class="summary-card">
        <span>Ingest</span>
        <strong>{{ draw?.ingest_status ?? 'n/d' }}</strong>
      </article>
      <article class="summary-card">
        <span>Source</span>
        <strong>{{ draw?.source_name ?? 'n/d' }}</strong>
      </article>
      <article class="summary-card">
        <span>Valid</span>
        <strong>{{ draw?.is_valid ? 'yes' : 'no' }}</strong>
      </article>
    </section>

    <section class="panel">
      <h3>Numeri estratti</h3>
      <div v-if="loading" class="muted-text">Caricamento in corso...</div>
      <div v-else class="numbers-grid">
        <div v-for="item in orderedNumbers" :key="item.id" class="number-chip">
          <span class="position">#{{ item.position }}</span>
          <strong>{{ item.number }}</strong>
        </div>
      </div>
    </section>

    <section class="panel">
      <h3>Numeri ordinati</h3>
      <div class="sorted-list">
        <span v-for="value in sortedNumbers" :key="value" class="sorted-chip">{{ value }}</span>
      </div>
    </section>

    <section class="panel">
      <h3>Numeri overtime</h3>
      <div class="sorted-list">
        <span v-for="item in overtimeNumberItems" :key="item.id" class="sorted-chip">{{ item.number }}</span>
        <span v-if="overtimeNumberItems.length === 0" class="muted-text">Non presenti.</span>
      </div>
    </section>

    <section class="panel">
      <h3>Numeri extra e opzioni</h3>
      <div class="extras-grid">
        <article class="extra-card">
          <span class="meta-label">Numeri extra</span>
          <div class="sorted-list">
            <span v-for="value in extraNumbers" :key="value" class="sorted-chip">{{ value }}</span>
            <span v-if="extraNumbers.length === 0" class="muted-text">Non disponibili nella sorgente.</span>
          </div>
        </article>
        <article class="extra-card">
          <span class="meta-label">Numero speciale</span>
          <strong>{{ goldNumber ?? 'Non disponibile' }}</strong>
        </article>
        <article class="extra-card">
          <span class="meta-label">Doppio speciale</span>
          <div class="sorted-list">
            <span v-for="value in doubleGoldNumbers" :key="value" class="sorted-chip">{{ value }}</span>
            <span v-if="doubleGoldNumbers.length === 0" class="muted-text">Non disponibile nella sorgente.</span>
          </div>
        </article>
        <article class="extra-card">
          <span class="meta-label">Numero gong</span>
          <strong>{{ gongNumber ?? 'Non disponibile' }}</strong>
        </article>
        <article class="extra-card">
          <span class="meta-label">Concorso speciale</span>
          <strong>{{ isSpecialContest ? 'Sì' : 'No' }}</strong>
        </article>
      </div>
    </section>

    <section class="panel">
      <h3>Metadata</h3>
      <div class="meta-grid">
        <div>
          <span class="meta-label">Data Source ID</span>
          <strong>{{ draw?.data_source_id ?? 'n/d' }}</strong>
        </div>
        <div>
          <span class="meta-label">Ingest Run ID</span>
          <strong>{{ draw?.ingest_run_id ?? 'n/d' }}</strong>
        </div>
        <div>
          <span class="meta-label">Draw Date</span>
          <strong>{{ draw?.draw_date ?? 'n/d' }}</strong>
        </div>
        <div>
          <span class="meta-label">Draw Time</span>
          <strong>{{ draw?.draw_time ?? 'n/d' }}</strong>
        </div>
        <div>
          <span class="meta-label">Official Progressivo</span>
          <strong>{{ draw?.official_progressivo_giornaliero ?? 'n/d' }}</strong>
        </div>
        <div>
          <span class="meta-label">Max Progressivo</span>
          <strong>{{ draw?.max_progressivo_giornaliero ?? 'n/d' }}</strong>
        </div>
        <div>
          <span class="meta-label">Local Progressive Index</span>
          <strong>{{ draw?.local_progressive_index ?? 'n/d' }}</strong>
        </div>
        <div>
          <span class="meta-label">Checksum</span>
          <strong class="breakable">{{ draw?.row_checksum ?? 'n/d' }}</strong>
        </div>
      </div>
    </section>

    <section class="panel">
      <h3>Source Payload</h3>
      <pre>{{ JSON.stringify(draw?.source_payload_json ?? {}, null, 2) }}</pre>
    </section>
  </div>
</template>

<style scoped>
.detail-page {
  display: grid;
  gap: 20px;
}

.hero-card,
.panel,
.summary-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
}

.hero-card,
.panel {
  padding: 24px;
}

.hero-card {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.hero-card h2 {
  margin: 0 0 6px;
}

.hero-card p,
.muted-text {
  margin: 0;
  color: var(--muted);
}

.summary-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
}

.summary-card {
  padding: 18px;
  display: grid;
  gap: 8px;
}

.summary-card span,
.meta-label,
.position {
  color: var(--muted);
  font-size: 0.88rem;
}

.summary-card strong,
.meta-grid strong {
  font-size: 1rem;
}

.status-pill {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--primary-soft);
  color: var(--primary);
}

.numbers-grid,
.sorted-list {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.number-chip,
.sorted-chip {
  border-radius: 14px;
  background: var(--surface-soft);
  border: 1px solid var(--border);
}

.number-chip {
  min-width: 76px;
  padding: 12px;
  display: grid;
  gap: 6px;
  text-align: center;
}

.sorted-chip {
  padding: 10px 14px;
  font-weight: 600;
}

.meta-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
}

.extras-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
}

.extra-card {
  padding: 18px;
  border-radius: 16px;
  background: var(--surface-soft);
  border: 1px solid var(--border);
  display: grid;
  gap: 10px;
}

.meta-grid > div {
  display: grid;
  gap: 8px;
}

.breakable {
  word-break: break-word;
}

pre {
  margin: 0;
  padding: 16px;
  border-radius: 14px;
  background: #f4f7fb;
  overflow-x: auto;
  white-space: pre-wrap;
  word-break: break-word;
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}

@media (max-width: 900px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
