<script setup lang="ts">
import { onMounted, ref } from 'vue'

import DataQualityIssueTable from '../components/DataQualityIssueTable.vue'
import GapReportCard from '../components/GapReportCard.vue'
import { fetchDataQualityGaps, fetchDataQualityIssues, fetchDataQualitySummary, type DataQualityIssueItem, type DataQualitySummaryResponse, type SourceGapReportItem } from '../../../services/api'

const issues = ref<DataQualityIssueItem[]>([])
const gaps = ref<SourceGapReportItem[]>([])
const summary = ref<DataQualitySummaryResponse | null>(null)
const error = ref<string | null>(null)

onMounted(async () => {
  try {
    const [issuesResponse, gapsResponse, summaryResponse] = await Promise.all([
      fetchDataQualityIssues(),
      fetchDataQualityGaps(),
      fetchDataQualitySummary(),
    ])

    issues.value = issuesResponse.data
    gaps.value = gapsResponse.data
    summary.value = summaryResponse.data
  } catch (loadError) {
    error.value = loadError instanceof Error ? loadError.message : 'Unable to load data quality.'
  }
})
</script>

<template>
  <div class="page">
    <div class="summary-grid">
      <div class="summary-card">
        <span>Quality Score</span>
        <strong>{{ summary?.quality_score ?? 'n/a' }}</strong>
      </div>
      <div class="summary-card">
        <span>Open Issues</span>
        <strong>{{ summary?.open_issues_count ?? 0 }}</strong>
      </div>
      <div class="summary-card">
        <span>Critical Issues</span>
        <strong>{{ summary?.critical_issues_count ?? 0 }}</strong>
      </div>
      <div class="summary-card">
        <span>Latest Gap Count</span>
        <strong>{{ summary?.latest_gap_count ?? 0 }}</strong>
      </div>
    </div>

    <p v-if="error" class="error">{{ error }}</p>

    <DataQualityIssueTable :issues="issues" />

    <div class="gaps">
      <GapReportCard v-for="gap in gaps.slice(0, 6)" :key="gap.id" :gap="gap" />
    </div>
  </div>
</template>

<style scoped>
.page { display: grid; gap: 20px; }
.summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; }
.summary-card { background: var(--surface); border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow); padding: 20px; }
.summary-card span { display: block; color: var(--muted); margin-bottom: 8px; }
.summary-card strong { font-size: 1.3rem; }
.gaps { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
.error { color: var(--muted); margin: 0; }
</style>
