<template>
  <div class="h-full flex flex-col bg-card border-r">
    <!-- Header -->
    <div class="p-4 border-b space-y-3">
      <div class="flex items-center justify-between">
        <h2 class="text-lg font-semibold">Database</h2>
        <Button
          @click="handleDisconnect"
          variant="ghost"
          size="sm"
          class="text-destructive hover:text-destructive"
        >
          Déconnexion
        </Button>
      </div>

      <!-- Active Connection Info -->
      <div v-if="connectionStore.activeConnection" class="space-y-1 text-xs text-muted-foreground">
        <div>📡 {{ connectionStore.activeConnection.connectionName }}</div>
        <div>👤 {{ connectionStore.activeConnection.username }}</div>
        <div class="flex items-center justify-between">
          <span>🗄️ {{ connectionStore.activeConnection.database }}</span>
          <Button
            @click="showDatabaseSelector = !showDatabaseSelector"
            variant="ghost"
            size="sm"
            class="h-6 px-2"
          >
            Changer
          </Button>
        </div>
      </div>

      <!-- Database Selector -->
      <div v-if="showDatabaseSelector" class="space-y-2">
        <div class="max-h-60 overflow-y-auto border rounded-md bg-background">
          <div
            v-for="db in sortedDatabases"
            :key="db"
            class="flex items-center justify-between px-3 py-2 hover:bg-accent cursor-pointer border-b last:border-b-0"
            @click="selectedDatabase = db; handleDatabaseSwitch(db)"
          >
            <span class="text-sm">{{ db }}</span>
            <button
              @click="toggleDatabaseFavorite(db, $event)"
              class="ml-2 text-lg hover:scale-110 transition-transform"
              :class="isDatabaseFavorite(db) ? 'text-yellow-500' : 'text-gray-400'"
            >
              {{ isDatabaseFavorite(db) ? '★' : '☆' }}
            </button>
          </div>
        </div>
      </div>

      <Button @click="loadSchemas" :disabled="schemaStore.isLoading" class="w-full">
        {{ schemaStore.isLoading ? 'Chargement...' : 'Actualiser' }}
      </Button>
    </div>

    <!-- Schemas list -->
    <ScrollArea class="flex-1">
      <div class="p-2">
        <div v-if="schemaStore.error" class="p-3 text-sm text-destructive">
          {{ schemaStore.error }}
        </div>

        <div class="mb-2">
          <Input v-model="filterQuery" placeholder="Schema filter" />
        </div>

        <div
          v-if="schemaFilter.length === 0 && !schemaStore.isLoading"
          class="p-3 text-sm text-muted-foreground"
        >
          Aucun schéma trouvé
        </div>

        <div v-for="schema in schemaFilter" :key="schema" class="mb-2">
          <Button
            @click="toggleSchema(schema)"
            variant="ghost"
            class="w-full justify-between"
            :class="{ 'bg-accent': expandedSchemas.has(schema) }"
          >
            <div class="flex items-center gap-2">
              <span class="text-muted-foreground">
                {{ expandedSchemas.has(schema) ? '▼' : '▶' }}
              </span>
              <span class="font-medium">{{ schema }}</span>
            </div>
            <button
              @click="toggleSchemaFavorite(schema, $event)"
              class="ml-2 text-lg hover:scale-110 transition-transform"
              :class="isSchemaFavorite(schema) ? 'text-yellow-500' : 'text-gray-400'"
            >
              {{ isSchemaFavorite(schema) ? '★' : '☆' }}
            </button>
          </Button>

          <!-- Tables list -->
          <div v-if="expandedSchemas.has(schema)" class="ml-6 mt-1 space-y-1">
            <div
              v-if="!schemaStore.tables.get(schema)"
              class="px-3 py-1.5 text-sm text-muted-foreground"
            >
              Chargement...
            </div>
            <div v-for="table in schemaStore.getTablesForSchema(schema)" :key="table.name" class="space-y-1">
              <Button
                @click="selectTable(schema, table.name, $event)"
                variant="ghost"
                size="sm"
                class="w-full justify-between"
                :class="{
                  'bg-primary text-primary-foreground':
                    schemaStore.currentSchema === schema &&
                    schemaStore.currentTable?.name === table.name,
                }"
              >
                <div class="flex items-center gap-2">
                  <span class="text-muted-foreground text-xs">
                    {{ expandedTables.has(`${schema}.${table.name}`) ? '▼' : '▶' }}
                  </span>
                  <span>{{ table.name }}</span>
                </div>
                <span class="text-xs text-muted-foreground">{{ table.column_count }} cols</span>
              </Button>

              <!-- Columns list -->
              <div
                v-if="expandedTables.has(`${schema}.${table.name}`) &&
                      schemaStore.tableStructure?.table === table.name &&
                      schemaStore.tableStructure?.schema === schema"
                class="ml-6 space-y-0.5"
              >
                <div
                  v-for="column in schemaStore.tableStructure.columns"
                  :key="column.name"
                  class="px-2 py-1 text-xs rounded hover:bg-accent/50 cursor-default"
                >
                  <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-foreground">{{ column.name }}</span>
                    <span class="text-muted-foreground text-[10px]">{{ column.type }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </ScrollArea>
  </div>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { ScrollArea } from '@/components/ui/scroll-area'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { useConnectionStore } from '@/stores/connection'
import { useSchemaStore } from '@/stores/schema'
import { useFavoritesStore } from '@/stores/favorites'
import { onMounted, ref, computed } from 'vue'
import Fuse from 'fuse.js'

const emit = defineEmits<{
  disconnect: []
  tableSelected: [schema: string, table: string]
}>()

const schemaStore = useSchemaStore()
const connectionStore = useConnectionStore()
const favoritesStore = useFavoritesStore()
const expandedSchemas = ref<Set<string>>(new Set())
const expandedTables = ref<Set<string>>(new Set())
const filterQuery = ref<string>('')
const showDatabaseSelector = ref(false)
const selectedDatabase = ref<string>('')
const availableDatabases = ref<string[]>([])

const sortedDatabases = computed(() => {
  if (!connectionStore.activeConnection) return availableDatabases.value

  return favoritesStore.sortDatabasesWithFavorites(
    availableDatabases.value,
    connectionStore.activeConnection.connectionName,
    connectionStore.activeConnection.username
  )
})

const schemaFilter = computed(() => {
  if (!connectionStore.activeConnection) return []

  let schemas = schemaStore.schemas

  // Apply fuzzy filter if query exists
  if (filterQuery.value !== '') {
    const fuse = new Fuse(schemas, {
      threshold: 0.8,
    })
    schemas = fuse.search(filterQuery.value).map((result) => result.item)
  }

  // Sort with favorites on top
  return favoritesStore.sortSchemasWithFavorites(
    schemas,
    connectionStore.activeConnection.connectionName,
    connectionStore.activeConnection.username,
    connectionStore.activeConnection.database
  )
})

onMounted(async () => {
  if (connectionStore.isConnected) {
    loadSchemas()

    // Load available databases for switching
    if (connectionStore.activeConnection) {
      availableDatabases.value = await connectionStore.listDatabases(
        connectionStore.activeConnection.connectionName,
        connectionStore.activeConnection.username
      )
    }
  }
})

async function loadSchemas() {
  await schemaStore.loadSchemas()
}

async function toggleSchema(schema: string) {
  if (expandedSchemas.value.has(schema)) {
    expandedSchemas.value.delete(schema)
  } else {
    expandedSchemas.value.add(schema)
    if (!schemaStore.tables.get(schema)) {
      await schemaStore.loadTables(schema)
    }
  }
}

async function selectTable(schema: string, table: string, event: Event) {
  event.stopPropagation()

  const tableKey = `${schema}.${table}`

  // Toggle expansion
  if (expandedTables.value.has(tableKey)) {
    expandedTables.value.delete(tableKey)
  } else {
    expandedTables.value.add(tableKey)
    // Load structure if not already loaded
    await schemaStore.loadTableStructure(schema, table)
  }

  emit('tableSelected', schema, table)
}

async function handleDatabaseSwitch(database: string) {
  const success = await connectionStore.switchDatabase(database)
  if (success) {
    showDatabaseSelector.value = false
    // Reload schemas for the new database
    schemaStore.reset()
    await loadSchemas()
  }
}

function handleDisconnect() {
  connectionStore.disconnect()
  schemaStore.reset()
  emit('disconnect')
}

function toggleDatabaseFavorite(database: string, event: Event) {
  event.stopPropagation()
  if (connectionStore.activeConnection) {
    favoritesStore.toggleDatabaseFavorite(
      connectionStore.activeConnection.connectionName,
      connectionStore.activeConnection.username,
      database
    )
  }
}

function toggleSchemaFavorite(schema: string, event: Event) {
  event.stopPropagation()
  if (connectionStore.activeConnection) {
    favoritesStore.toggleSchemaFavorite(
      connectionStore.activeConnection.connectionName,
      connectionStore.activeConnection.username,
      connectionStore.activeConnection.database,
      schema
    )
  }
}

function isDatabaseFavorite(database: string): boolean {
  if (!connectionStore.activeConnection) return false
  return favoritesStore.isDatabaseFavorite(
    connectionStore.activeConnection.connectionName,
    connectionStore.activeConnection.username,
    database
  )
}

function isSchemaFavorite(schema: string): boolean {
  if (!connectionStore.activeConnection) return false
  return favoritesStore.isSchemaFavorite(
    connectionStore.activeConnection.connectionName,
    connectionStore.activeConnection.username,
    connectionStore.activeConnection.database,
    schema
  )
}
</script>
