<script setup lang="ts">
import { onMounted, ref } from 'vue'

import ApprovalRequestCard from '../components/ApprovalRequestCard.vue'
import {
  approveApprovalRequest,
  fetchApprovalRequests,
  rejectApprovalRequest,
  type ApprovalRequestItem,
} from '../../../services/api'

const loading = ref(false)
const error = ref<string | null>(null)
const actingId = ref<string | null>(null)
const requests = ref<ApprovalRequestItem[]>([])

async function loadData() {
  loading.value = true
  error.value = null
  try {
    const response = await fetchApprovalRequests()
    requests.value = response.data
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    loading.value = false
  }
}

async function handleApprove(id: string) {
  actingId.value = id
  error.value = null
  try {
    await approveApprovalRequest(id, { reason: 'Approved from UI review.', promote_now: false })
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    actingId.value = null
  }
}

async function handleReject(id: string) {
  actingId.value = id
  error.value = null
  try {
    await rejectApprovalRequest(id, { reason: 'Rejected from UI review.' })
    await loadData()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Errore inatteso'
  } finally {
    actingId.value = null
  }
}

onMounted(loadData)
</script>

<template>
  <div class="page">
    <section class="hero-card">
      <div>
        <h2>Approval Requests</h2>
        <p>Workflow esplicito di approvazione prima della promozione governata.</p>
      </div>
    </section>

    <p v-if="error" class="error-banner">{{ error }}</p>

    <section class="grid">
      <article v-for="item in requests" :key="item.id" class="request-shell">
        <ApprovalRequestCard :approval-request="item" />
        <div class="actions" v-if="item.status === 'open'">
          <button class="primary-button" :disabled="actingId === item.id" @click="handleApprove(item.id)">Approve</button>
          <button class="secondary-button" :disabled="actingId === item.id" @click="handleReject(item.id)">Reject</button>
        </div>
      </article>
    </section>
  </div>
</template>

<style scoped>
.page { display: grid; gap: 20px; }
.hero-card { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: var(--shadow); padding: 24px; }
.hero-card h2, .hero-card p { margin: 0; }
.hero-card p { color: var(--muted); }
.grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
.request-shell { display: grid; gap: 10px; }
.actions { display: flex; gap: 10px; }
.primary-button, .secondary-button { border: 0; border-radius: 12px; padding: 12px 16px; cursor: pointer; }
.primary-button { background: var(--primary); color: #fff; }
.secondary-button { background: var(--surface-soft); }
.error-banner { margin: 0; padding: 12px 14px; border-radius: 12px; background: #ffe5e0; color: var(--danger); }
</style>
