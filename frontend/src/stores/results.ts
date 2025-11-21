import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { apiService } from '@/services/api'
import { useQueryStore } from './query'

export interface CellModification {
  rowIndex: number
  column: string
  originalValue: any
  newValue: any
}

export const useResultsStore = defineStore('results', () => {
  const modifications = ref<Map<string, CellModification>>(new Map())
  // Store original rows data to preserve primary key values
  const originalRows = ref<any[]>([])

  // Create a key for tracking modifications
  function getModificationKey(rowIndex: number, column: string): string {
    return `${rowIndex}-${column}`
  }

  function updateCell(rowIndex: number, column: string, newValue: any, originalValue?: any): void {
    const key = getModificationKey(rowIndex, column)
    modifications.value.set(key, {
      rowIndex,
      column,
      originalValue: originalValue ?? undefined,
      newValue
    })

    // Update the actual data in the query result for live display
    const queryStore = useQueryStore()
    if (queryStore.queryResult && 'rows' in queryStore.queryResult && queryStore.queryResult.rows) {
      const rows = queryStore.queryResult.rows
      if (rows[rowIndex]) {
        rows[rowIndex][column] = newValue
      }
    }
  }

  function setOriginalRows(rows: any[]): void {
    // Deep clone to preserve original values
    originalRows.value = JSON.parse(JSON.stringify(rows))
  }

  function clearModifications(): void {
    modifications.value.clear()
    originalRows.value = []
  }

  function hasModifications(): boolean {
    return modifications.value.size > 0
  }

  const modificationsList = computed(() => {
    return Array.from(modifications.value.values())
  })

  async function saveChanges(
    schema: string,
    table: string,
    rows: any[],
    columns: string[],
    primaryKeyColumn?: string,
    tabId?: string
  ): Promise<void> {
    if (!hasModifications()) {
      throw new Error('Aucune modification à enregistrer')
    }

    // Build UPDATE queries for each modification
    const updates: Array<{ rowIndex: number; column: string; newValue: any }> = modificationsList.value

    console.log('saveChanges called with primaryKeyColumn:', primaryKeyColumn)

    // Extract original primary key values for each modified row
    const originalPrimaryKeyValues: Record<number, any> = {}
    if (primaryKeyColumn && originalRows.value.length > 0) {
      updates.forEach((update) => {
        if (!(update.rowIndex in originalPrimaryKeyValues)) {
          originalPrimaryKeyValues[update.rowIndex] = originalRows.value[update.rowIndex]?.[primaryKeyColumn]
        }
      })
    }

    try {
      await apiService.saveRowChanges({
        schema,
        table,
        updates,
        rows, // Send current rows (with modifications for display)
        columns,
        primaryKeyColumn,
        originalPrimaryKeyValues,
        tabId
      })

      clearModifications()
    } catch (error) {
      throw error
    }
  }

  return {
    modifications,
    updateCell,
    clearModifications,
    hasModifications,
    modificationsList,
    saveChanges,
    setOriginalRows
  }
})
