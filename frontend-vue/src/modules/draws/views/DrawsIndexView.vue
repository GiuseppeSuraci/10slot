<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import { fetchDrawAnalyticsSummary, type DrawAnalyticsSummaryResponse } from '../../../services/api'
import { useAppStore } from '../../../stores/app'
import { formatDateTime } from '../../../utils/datetime'

const store = useAppStore()
const analytics = ref<DrawAnalyticsSummaryResponse | null>(null)

onMounted(async () => {
  await Promise.all([
    store.loadDraws(),
    loadAnalytics(),
  ])
})

const draws = computed(() => store.draws?.data ?? [])
const drawsSummary = computed(() => store.draws?.summary)

function shortChecksum(checksum: string): string {
  return checksum.length > 12 ? `${checksum.slice(0, 12)}...` : checksum
}

async function loadAnalytics() {
  analytics.value = await fetchDrawAnalyticsSummary()
}
</script>

<template>
  <div class="draws-page">
    <div class="page-header">
      <div>
        <h2>Estrazioni archiviate</h2>
        <p>Vista delle estrazioni presenti nel database con riepilogo del perimetro storico sincronizzato.</p>
      </div>
      <div class="summary-grid">
        <div class="summary-card">
          <span>Totale uscite</span>
          <strong>{{ drawsSummary?.total_draws ?? store.draws?.total ?? 0 }}</strong>
        </div>
        <div class="summary-card">
          <span>Prima uscita</span>
          <strong>{{ drawsSummary?.first_draw_ts ? formatDateTime(drawsSummary.first_draw_ts) : 'n/d' }}</strong>
        </div>
        <div class="summary-card">
          <span>Ultima uscita</span>
          <strong>{{ drawsSummary?.last_draw_ts ? formatDateTime(drawsSummary.last_draw_ts) : 'n/d' }}</strong>
        </div>
      </div>
    </div>

    <p v-if="store.error" class="error-banner">{{ store.error }}</p>

    <div v-if="analytics" class="analytics-grid">
      <section class="analytics-card">
        <h3>Numeri Più Frequenti</h3>
        <p>Storico completo</p>
        <div class="chip-grid">
          <span v-for="item in analytics.most_frequent_all_time" :key="`all-${item.number}`" class="stat-chip">
            {{ item.number }} · {{ item.count }}
          </span>
        </div>
      </section>

      <section class="analytics-card">
        <h3>Hot Numbers</h3>
        <p>Ultime {{ analytics.window_sizes.recent_frequency_draws }} uscite</p>
        <div class="chip-grid">
          <span v-for="item in analytics.most_frequent_last_72" :key="`recent-${item.number}`" class="stat-chip">
            {{ item.number }} · {{ item.count }}
          </span>
        </div>
      </section>

      <section class="analytics-card">
        <h3>Ritardatari</h3>
        <p>Delay in numero di uscite</p>
        <div class="chip-grid">
          <span v-for="item in analytics.most_delayed_numbers" :key="`delay-${item.number}`" class="stat-chip">
            {{ item.number }} · {{ item.current_delay_draws }}
          </span>
        </div>
      </section>

      <section class="analytics-card analytics-card-wide">
        <h3>Combinazioni Ricorrenti</h3>
        <p>Coppie più frequenti nelle ultime {{ analytics.window_sizes.pair_frequency_draws }} uscite</p>
        <div class="chip-grid">
          <span v-for="item in analytics.top_pairs_last_72" :key="`pair-${item.pair.join('-')}`" class="stat-chip">
            {{ item.pair.join('-') }} · {{ item.count }}
          </span>
        </div>
      </section>

      <section class="analytics-card analytics-card-wide">
        <h3>Combinazioni Candidate</h3>
        <p>Profili deterministici basati su frequenze recenti, ritardo e co-occorrenze.</p>
        <div class="combination-grid">
          <article v-for="combination in analytics.candidate_combinations" :key="combination.key" class="combination-card">
            <header>
              <strong>{{ combination.label }}</strong>
              <span>{{ combination.numbers.length }} numeri</span>
            </header>
            <div class="chip-grid">
              <span v-for="number in combination.numbers" :key="`${combination.key}-${number}`" class="stat-chip">
                {{ number }}
              </span>
            </div>
            <p>{{ combination.rationale }}</p>
          </article>
        </div>
      </section>
    </div>

    <div class="table-card">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Draw TS</th>
            <th>Prog.</th>
            <th>Count</th>
            <th>Overtime</th>
            <th>Special</th>
            <th>Validation</th>
            <th>Ingest</th>
            <th>Checksum</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="draw in draws" :key="draw.id">
            <td>{{ draw.id }}</td>
            <td>{{ formatDateTime(draw.draw_ts) }}</td>
            <td>{{ draw.official_progressivo_giornaliero ?? 'n/d' }}</td>
            <td>{{ draw.numbers_count }}</td>
            <td>{{ draw.overtime_numbers_count ?? 0 }}</td>
            <td>{{ draw.special_number ?? 'n/d' }}</td>
            <td><span class="status-pill">{{ draw.validation_status }}</span></td>
            <td><span class="status-pill">{{ draw.ingest_status }}</span></td>
            <td>{{ shortChecksum(draw.row_checksum) }}</td>
            <td>
              <RouterLink :to="`/draws/${draw.id}`" class="detail-link">Detail</RouterLink>
            </td>
          </tr>
          <tr v-if="draws.length === 0">
            <td colspan="10" class="empty-state">Nessuna draw disponibile.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.draws-page {
  display: grid;
  gap: 20px;
}

.page-header,
.analytics-card,
.table-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.page-header h2 {
  margin: 0 0 6px;
}

.page-header p {
  margin: 0;
  color: var(--muted);
}

.summary-card {
  min-width: 160px;
  padding: 14px 18px;
  border-radius: 14px;
  background: var(--surface-soft);
  text-align: center;
}

.summary-card span {
  display: block;
  margin-bottom: 6px;
  color: var(--muted);
  font-size: 0.9rem;
}

.summary-card strong {
  display: block;
  font-size: 1rem;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(160px, 1fr));
  gap: 12px;
}

.analytics-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.analytics-card {
  display: grid;
  gap: 12px;
}

.analytics-card h3 {
  margin: 0;
}

.analytics-card p {
  margin: 0;
  color: var(--muted);
}

.analytics-card-wide {
  grid-column: 1 / -1;
}

.chip-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.combination-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}

.combination-card {
  display: grid;
  gap: 10px;
  padding: 16px;
  border-radius: 16px;
  background: var(--surface-soft);
  border: 1px solid var(--border);
}

.combination-card header {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: baseline;
}

.combination-card header span,
.combination-card p {
  color: var(--muted);
}

.combination-card p {
  margin: 0;
  line-height: 1.45;
}

.stat-chip {
  display: inline-flex;
  padding: 8px 12px;
  border-radius: 999px;
  background: var(--surface-soft);
  border: 1px solid var(--border);
  font-weight: 600;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  text-align: left;
  padding: 12px 8px;
  border-bottom: 1px solid var(--border);
}

th {
  color: var(--muted);
  font-size: 0.92rem;
}

.status-pill {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--primary-soft);
  color: var(--primary);
  font-size: 0.88rem;
}

.detail-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 8px 12px;
  border-radius: 10px;
  background: var(--primary-soft);
  color: var(--primary);
  font-weight: 600;
}

.empty-state,
.error-banner {
  color: var(--muted);
}

.error-banner {
  margin: 0;
  padding: 12px 14px;
  border-radius: 12px;
  background: #ffe5e0;
  color: var(--danger);
}

@media (max-width: 900px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .summary-grid {
    width: 100%;
    grid-template-columns: 1fr;
  }

  .analytics-grid {
    grid-template-columns: 1fr;
  }

  .combination-grid {
    grid-template-columns: 1fr;
  }

  .table-card {
    overflow-x: auto;
  }

  table {
    min-width: 980px;
  }
}
</style>
