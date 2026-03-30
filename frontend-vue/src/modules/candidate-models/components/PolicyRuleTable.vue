<script setup lang="ts">
defineProps<{
  policies: Record<string, Record<string, number | string | boolean | null>>
}>()

const editableKeys = new Set([
  'minimum_stability_score',
  'minimum_confidence_score',
  'minimum_benchmark_score',
  'promotable_governance_score',
  'reject_benchmark_delta_threshold',
  'watchlist_window_threshold',
  'minimum_shadow_observations',
  'shadow_ready_confidence_threshold',
  'active_monitor_warning_threshold',
  'active_monitor_critical_threshold',
  'drift_warning_delta_top20',
  'drift_critical_delta_top20',
  'drift_minimum_recent_snapshots',
  'auto_open_approval_request',
  'auto_promote_when_ready',
  'approval_request_expiry_hours',
  'require_approval_for_promotion',
])

function formatValue(value: number | string | boolean | null) {
  if (typeof value === 'boolean') {
    return value ? 'true' : 'false'
  }

  return value ?? 'null'
}

function isEditable(key: string) {
  return editableKeys.has(key)
}
</script>

<template>
  <div class="policy-groups">
    <section v-for="(groupPolicies, groupName) in policies" :key="groupName" class="policy-group">
      <div class="group-head">
        <h3>{{ groupName }}</h3>
        <span>{{ Object.keys(groupPolicies).length }} rules</span>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Key</th>
              <th>Value</th>
              <th>Editable</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(value, key) in groupPolicies" :key="`${groupName}-${key}`">
              <td>{{ key }}</td>
              <td><code>{{ formatValue(value) }}</code></td>
              <td>{{ isEditable(key) ? 'yes' : 'no' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<style scoped>
.policy-groups {
  display: grid;
  gap: 18px;
}

.policy-group {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--shadow);
  padding: 24px;
}

.group-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}

.group-head h3,
.group-head span {
  margin: 0;
}

.group-head span {
  color: var(--muted);
}

.table-wrap {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  text-align: left;
  padding: 12px 10px;
  border-bottom: 1px solid var(--border);
}

th {
  color: var(--muted);
  font-weight: 600;
}

code {
  color: #1d3557;
}
</style>
