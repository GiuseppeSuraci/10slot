import { defineStore } from 'pinia'

import { fetchDependencyHealth, fetchDraws, fetchHealth, type DependencyResponse, type HealthResponse, type PaginatedDrawsResponse } from '../services/api'

interface AppState {
  health: HealthResponse | null
  dependencies: DependencyResponse | null
  draws: PaginatedDrawsResponse | null
  loading: boolean
  error: string | null
}

export const useAppStore = defineStore('app', {
  state: (): AppState => ({
    health: null,
    dependencies: null,
    draws: null,
    loading: false,
    error: null,
  }),
  actions: {
    async loadDashboard() {
      this.loading = true
      this.error = null

      try {
        const [health, dependencies, draws] = await Promise.all([
          fetchHealth(),
          fetchDependencyHealth(),
          fetchDraws(),
        ])

        this.health = health
        this.dependencies = dependencies
        this.draws = draws
      } catch (error) {
        this.error = error instanceof Error ? error.message : 'Unexpected error'
      } finally {
        this.loading = false
      }
    },
    async loadDraws() {
      this.loading = true
      this.error = null

      try {
        this.draws = await fetchDraws()
      } catch (error) {
        this.error = error instanceof Error ? error.message : 'Unexpected error'
      } finally {
        this.loading = false
      }
    },
  },
})
