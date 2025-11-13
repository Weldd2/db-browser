import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { QueryResult, QueryHistoryItem, MultipleQueryResult } from '@/types'
import { apiService } from '@/services/api'
import { useTabsStore } from './tabs'

export const useQueryStore = defineStore('query', () => {
  const currentQuery = ref('')
  const queryResult = ref<QueryResult | MultipleQueryResult | null>(null)
  const queryHistory = ref<QueryHistoryItem[]>([])
  const isExecuting = ref(false)
  const error = ref<string | null>(null)
  const searchPath = ref<string | null>(null)

  async function executeQuery(query: string): Promise<void> {
    if (!query.trim()) {
      error.value = 'Query cannot be empty'
      return
    }

    const tabsStore = useTabsStore()
    const tabId = tabsStore.activeTabId

    isExecuting.value = true
    error.value = null
    const startTime = Date.now()

    try {
      const result = await apiService.executeQuery(query, searchPath.value || undefined, tabId || undefined)
      queryResult.value = result

      // Gérer l'historique différemment pour les requêtes multiples
      if ('multiple' in result && result.multiple) {
        const historyItem: QueryHistoryItem = {
          id: crypto.randomUUID(),
          query,
          timestamp: new Date(),
          execution_time: result.total_execution_time,
          success: result.results.every(r => r.success)
        }
        if (!historyItem.success) {
          const errors = result.results.filter(r => !r.success).map(r => r.error).join('; ')
          historyItem.error = errors
        }
        queryHistory.value.unshift(historyItem)
      } else {
        // Add to history (single query)
        const historyItem: QueryHistoryItem = {
          id: crypto.randomUUID(),
          query,
          timestamp: new Date(),
          execution_time: result.execution_time,
          success: true
        }
        queryHistory.value.unshift(historyItem)
      }

      // Keep only last 50 queries
      if (queryHistory.value.length > 50) {
        queryHistory.value = queryHistory.value.slice(0, 50)
      }

      // Save to localStorage
      saveHistory()
    } catch (err: any) {
      const errorMessage = err.response?.data?.message || err.message || 'Query execution failed'
      error.value = errorMessage

      // Add failed query to history
      const historyItem: QueryHistoryItem = {
        id: crypto.randomUUID(),
        query,
        timestamp: new Date(),
        execution_time: Date.now() - startTime,
        success: false,
        error: errorMessage
      }
      queryHistory.value.unshift(historyItem)
      saveHistory()
    } finally {
      isExecuting.value = false
    }
  }

  function loadHistory(): void {
    const stored = localStorage.getItem('query_history')
    if (stored) {
      try {
        const parsed = JSON.parse(stored)
        queryHistory.value = parsed.map((item: any) => ({
          ...item,
          timestamp: new Date(item.timestamp)
        }))
      } catch {
        queryHistory.value = []
      }
    }
  }

  function saveHistory(): void {
    localStorage.setItem('query_history', JSON.stringify(queryHistory.value))
  }

  function clearHistory(): void {
    queryHistory.value = []
    localStorage.removeItem('query_history')
  }

  function setCurrentQuery(query: string): void {
    currentQuery.value = query
  }

  function setSearchPath(schema: string | null): void {
    searchPath.value = schema
  }

  return {
    currentQuery,
    queryResult,
    queryHistory,
    isExecuting,
    error,
    searchPath,
    executeQuery,
    loadHistory,
    clearHistory,
    setCurrentQuery,
    setSearchPath
  }
})
