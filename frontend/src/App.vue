<template>
  <div class="h-screen w-screen overflow-hidden dark">
    <!-- Connection wizard modal -->
    <ConnectionWizard v-if="!connectionStore.isConnected" @connected="handleConnected" />

    <!-- Main layout -->
    <div v-else class="h-full flex">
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
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useConnectionStore } from '@/stores/connection'
import { useQueryStore } from '@/stores/query'
import ConnectionWizard from '@/components/connection/ConnectionWizard.vue'
import SchemaSidebar from '@/components/schema/SchemaSidebar.vue'
import SqlEditor from '@/components/editor/SqlEditor.vue'
import QueryResults from '@/components/results/QueryResults.vue'

const connectionStore = useConnectionStore()
const queryStore = useQueryStore()

onMounted(async () => {
  // Load query history and check for active connection
  queryStore.loadHistory()
  await connectionStore.loadActiveConnection()
})

function handleConnected() {
  // Connection successful, main UI will be shown
}

function handleDisconnect() {
  // User disconnected, show connection form again
}

function handleTableSelected(schema: string, table: string) {
  // Could auto-fill editor with SELECT query
  const query = `SELECT * FROM ${schema}.${table} LIMIT 100;`
  queryStore.setCurrentQuery(query)
}

function handleSelectQuery(query: string) {
  queryStore.setCurrentQuery(query)
}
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
