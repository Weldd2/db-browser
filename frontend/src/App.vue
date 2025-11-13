<template>
  <div class="h-screen w-screen overflow-hidden dark">
    <div class="h-full flex flex-col">
      <!-- Tab bar - always visible -->
      <TabBar />

      <!-- Connection wizard modal for tabs without connection -->
      <ConnectionWizard
        v-if="tabsStore.activeTab && !tabsStore.activeTab.isConnected"
        @connected="handleConnected"
      />

      <!-- Main layout - only show if tab has connection -->
      <div v-else-if="tabsStore.activeTab && tabsStore.activeTab.isConnected" class="flex-1 flex overflow-hidden">
        <!-- Sidebar -->
        <div class="w-64 flex-shrink-0">
          <SchemaSidebar @disconnect="handleDisconnect" @table-selected="handleTableSelected" />
        </div>

        <!-- Main content area -->
        <div class="flex-1 flex flex-col overflow-auto">
          <!-- SQL Editor (top half) -->
          <div class="h-1/2 border-b">
            <SqlEditor />
          </div>

          <!-- Query Results (bottom half) -->
          <div class="h-1/2">
            <QueryResults @select-query="handleSelectQuery" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, watch } from 'vue'
import { useConnectionStore } from '@/stores/connection'
import { useQueryStore } from '@/stores/query'
import { useSchemaStore } from '@/stores/schema'
import { useTabsStore } from '@/stores/tabs'
import ConnectionWizard from '@/components/connection/ConnectionWizard.vue'
import SchemaSidebar from '@/components/schema/SchemaSidebar.vue'
import SqlEditor from '@/components/editor/SqlEditor.vue'
import QueryResults from '@/components/results/QueryResults.vue'
import TabBar from '@/components/tabs/TabBar.vue'

const connectionStore = useConnectionStore()
const queryStore = useQueryStore()
const schemaStore = useSchemaStore()
const tabsStore = useTabsStore()

onMounted(async () => {
  // Initialize tabs first
  tabsStore.loadTabs()

  // Load initial tab state
  if (tabsStore.activeTab) {
    syncStoresFromTab(tabsStore.activeTab.id)
  }
})

// Sync global stores from tab state
function syncStoresFromTab(tabId: string) {
  const tab = tabsStore.tabs.find(t => t.id === tabId)
  if (!tab) return

  // Sync connection
  if (tab.connection) {
    connectionStore.activeConnection = tab.connection
    connectionStore.isConnected = tab.isConnected
    connectionStore.setTabConnection(tabId, tab.connection)
  } else {
    connectionStore.activeConnection = null
    connectionStore.isConnected = false
  }

  // Sync schema state
  const schemaState = tab.schemaState
  schemaStore.schemas = schemaState.schemas
  schemaStore.tables = schemaState.tables
  schemaStore.currentSchema = schemaState.currentSchema
  schemaStore.currentTable = schemaState.currentTable
  schemaStore.tableStructure = schemaState.tableStructure
  schemaStore.isLoading = schemaState.isLoading
  schemaStore.error = schemaState.error

  // Sync query state
  const queryState = tab.queryState
  queryStore.currentQuery = queryState.currentQuery
  queryStore.queryResult = queryState.results
  queryStore.isExecuting = queryState.isExecuting
  queryStore.error = queryState.error
}

// Watch active tab changes and sync
watch(() => tabsStore.activeTabId, (newTabId) => {
  if (newTabId) {
    syncStoresFromTab(newTabId)
  }
})

// Save current state to active tab
function saveStateToTab() {
  if (!tabsStore.activeTabId) return

  // Save schema state
  tabsStore.updateTabSchemaState(tabsStore.activeTabId, {
    schemas: schemaStore.schemas,
    tables: schemaStore.tables,
    currentSchema: schemaStore.currentSchema,
    currentTable: schemaStore.currentTable,
    tableStructure: schemaStore.tableStructure,
    isLoading: schemaStore.isLoading,
    error: schemaStore.error
  })

  // Save query state
  tabsStore.updateTabQueryState(tabsStore.activeTabId, {
    currentQuery: queryStore.currentQuery,
    results: queryStore.queryResult,
    isExecuting: queryStore.isExecuting,
    error: queryStore.error
  })
}

function handleConnected() {
  // Connection successful, update current tab
  if (tabsStore.activeTabId && connectionStore.activeConnection) {
    tabsStore.updateTabConnection(tabsStore.activeTabId, connectionStore.activeConnection)
  }
}

function handleDisconnect() {
  // User disconnected, clear tab
  if (tabsStore.activeTabId) {
    tabsStore.disconnectTab(tabsStore.activeTabId)
    connectionStore.removeTabConnection(tabsStore.activeTabId)

    // Clear stores
    connectionStore.activeConnection = null
    connectionStore.isConnected = false
    schemaStore.reset()
    queryStore.currentQuery = ''
    queryStore.queryResult = null
  }
}

function handleTableSelected(schema: string, table: string) {
  // Auto-fill editor with SELECT query
  const query = `SELECT * FROM ${schema}.${table} LIMIT 100;`
  queryStore.setCurrentQuery(query)
  saveStateToTab()
}

function handleSelectQuery(query: string) {
  queryStore.setCurrentQuery(query)
  saveStateToTab()
}

// Watch for schema store changes and save to tab
watch(() => schemaStore.schemas, () => saveStateToTab(), { deep: true })
watch(() => schemaStore.tables, () => saveStateToTab(), { deep: true })
watch(() => schemaStore.tableStructure, () => saveStateToTab(), { deep: true })

// Watch for query store changes and save to tab
watch(() => queryStore.currentQuery, () => saveStateToTab())
watch(() => queryStore.queryResult, () => saveStateToTab(), { deep: true })

// Watch connection changes and update active tab
watch(() => connectionStore.activeConnection, (newConnection) => {
  if (tabsStore.activeTabId && newConnection) {
    tabsStore.updateTabConnection(tabsStore.activeTabId, newConnection)
    connectionStore.setTabConnection(tabsStore.activeTabId, newConnection)
  }
}, { deep: true })
</script>

<style>
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  font-family:
    -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
}
</style>
