<script setup lang="ts">
import { ref } from 'vue'

import AppSidebar from './AppSidebar.vue'
import AppTopbar from './AppTopbar.vue'

const collapsed = ref(false)
</script>

<template>
  <div class="app-shell">
    <AppSidebar :collapsed="collapsed" />

    <main class="app-main">
      <AppTopbar :collapsed="collapsed" @toggle="collapsed = !collapsed" />
      <section class="page-content">
        <RouterView />
      </section>
    </main>
  </div>
</template>

<style scoped>
.app-shell {
  display: flex;
  min-height: 100vh;
}

.app-main {
  flex: 1;
  padding: 24px;
}

.page-content {
  margin-top: 20px;
}

@media (max-width: 900px) {
  .app-shell {
    flex-direction: column;
  }

  .app-main {
    padding: 16px;
  }
}
</style>
