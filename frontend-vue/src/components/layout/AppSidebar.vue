<script setup lang="ts">
defineProps<{
  collapsed: boolean
}>()

const links = [
  { label: 'Dashboard', to: '/' },
  { label: 'Estrazioni', to: '/draws' },
  { label: 'Data Sources', to: '/data-sources' },
  { label: 'Source Sync', to: '/source-sync-runs' },
  { label: 'Data Quality', to: '/data-quality' },
  { label: 'Feature Lab', to: '/feature-lab' },
  { label: 'Feature Usefulness', to: '/feature-usefulness' },
  { label: 'Training Runs', to: '/training-runs' },
  { label: 'Training Rankings', to: '/training-rankings' },
  { label: 'Backtest Runs', to: '/backtest-runs' },
  { label: 'Improvement', to: '/improvement' },
  { label: 'Candidates', to: '/candidates' },
  { label: 'Active Model', to: '/active-model-center' },
  { label: 'Shadow Runs', to: '/shadow-runs' },
  { label: 'Approval Requests', to: '/approval-requests' },
  { label: 'Active Monitoring', to: '/active-monitoring' },
  { label: 'System Mode', to: '/system-mode' },
  { label: 'Policies', to: '/policies' },
  { label: 'Drift Alerts', to: '/drift-alerts' },
  { label: 'Orchestration', to: '/orchestration' },
  { label: 'Scheduled Jobs', to: '/scheduled-jobs' },
  { label: 'Auto Actions', to: '/auto-actions' },
  { label: 'Housekeeping', to: '/housekeeping' },
]
</script>

<template>
  <aside class="sidebar" :class="{ collapsed }">
    <div class="brand">
      <div class="brand-mark">TQ</div>
      <div v-if="!collapsed" class="brand-copy">
        <strong>TenLotto 5M</strong>
        <span>Quant Engine</span>
      </div>
    </div>

    <nav class="nav">
      <RouterLink v-for="link in links" :key="link.to" :to="link.to" class="nav-link">
        {{ link.label }}
      </RouterLink>
    </nav>
  </aside>
</template>

<style scoped>
.sidebar {
  width: 260px;
  min-height: 100vh;
  padding: 24px 18px;
  background: rgba(9, 20, 38, 0.92);
  color: #f8fbff;
  transition: width 0.2s ease;
}

.sidebar.collapsed {
  width: 92px;
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 32px;
}

.brand-mark {
  width: 42px;
  height: 42px;
  border-radius: 14px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, #63b3ed, #2b6cb0);
  font-weight: 700;
}

.brand-copy {
  display: flex;
  flex-direction: column;
  line-height: 1.1;
}

.brand-copy span {
  color: rgba(248, 251, 255, 0.7);
  font-size: 0.86rem;
}

.nav {
  display: grid;
  gap: 10px;
}

.nav-link {
  padding: 12px 14px;
  border-radius: 12px;
  color: rgba(248, 251, 255, 0.84);
  transition: background 0.2s ease, color 0.2s ease;
}

.nav-link.router-link-active {
  background: rgba(255, 255, 255, 0.12);
  color: #ffffff;
}

@media (max-width: 900px) {
  .sidebar {
    width: 100%;
    min-height: auto;
    padding-bottom: 12px;
  }

  .sidebar.collapsed {
    width: 100%;
  }
}
</style>
