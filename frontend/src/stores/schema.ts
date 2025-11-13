import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { Table, TableStructure } from '@/types'
import { apiService } from '@/services/api'
import { useTabsStore } from './tabs'

export const useSchemaStore = defineStore('schema', () => {
  const schemas = ref<string[]>([])
  const tables = ref<Map<string, Table[]>>(new Map())
  const currentSchema = ref<string | null>(null)
  const currentTable = ref<Table | null>(null)
  const tableStructure = ref<TableStructure | null>(null)
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  async function loadSchemas(): Promise<void> {
    const tabsStore = useTabsStore()
    const tabId = tabsStore.activeTabId

    isLoading.value = true
    error.value = null
    try {
      schemas.value = await apiService.getSchemas(tabId || undefined)
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Failed to load schemas'
      schemas.value = []
    } finally {
      isLoading.value = false
    }
  }

  async function loadTables(schema: string): Promise<void> {
    const tabsStore = useTabsStore()
    const tabId = tabsStore.activeTabId

    isLoading.value = true
    error.value = null
    try {
      const schemaTables = await apiService.getTables(schema, tabId || undefined)
      tables.value.set(schema, schemaTables)
      currentSchema.value = schema
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Failed to load tables'
    } finally {
      isLoading.value = false
    }
  }

  async function loadTableStructure(schema: string, table: string): Promise<void> {
    const tabsStore = useTabsStore()
    const tabId = tabsStore.activeTabId

    isLoading.value = true
    error.value = null
    try {
      tableStructure.value = await apiService.getTableStructure(schema, table, tabId || undefined)
      currentTable.value = { name: table, column_count: tableStructure.value.columns.length }
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Failed to load table structure'
      tableStructure.value = null
    } finally {
      isLoading.value = false
    }
  }

  function getTablesForSchema(schema: string): Table[] {
    return tables.value.get(schema) || []
  }

  function reset(): void {
    schemas.value = []
    tables.value.clear()
    currentSchema.value = null
    currentTable.value = null
    tableStructure.value = null
    error.value = null
  }

  return {
    schemas,
    tables,
    currentSchema,
    currentTable,
    tableStructure,
    isLoading,
    error,
    loadSchemas,
    loadTables,
    loadTableStructure,
    getTablesForSchema,
    reset
  }
})
