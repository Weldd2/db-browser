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
          </Button>

          <!-- Tables list -->
          <div v-if="expandedSchemas.has(schema)" class="ml-6 mt-1 space-y-1">
            <div
              v-if="!schemaStore.tables.get(schema)"
              class="px-3 py-1.5 text-sm text-muted-foreground"
            >
              Chargement...
            </div>
            <Button
              v-for="table in schemaStore.getTablesForSchema(schema)"
              :key="table.name"
              @click="selectTable(schema, table.name)"
              variant="ghost"
              size="sm"
              class="w-full justify-between"
              :class="{
                'bg-primary text-primary-foreground':
                  schemaStore.currentSchema === schema &&
                  schemaStore.currentTable?.name === table.name,
              }"
            >
              <span>{{ table.name }}</span>
              <span class="text-xs text-muted-foreground">{{ table.column_count }} cols</span>
            </Button>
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
import { useConnectionStore } from '@/stores/connection'
import { useSchemaStore } from '@/stores/schema'
import { onMounted, ref, computed } from 'vue'
import Fuse from 'fuse.js'

const emit = defineEmits<{
  disconnect: []
  tableSelected: [schema: string, table: string]
}>()

const schemaStore = useSchemaStore()
const connectionStore = useConnectionStore()
const expandedSchemas = ref<Set<string>>(new Set())
const filterQuery = ref<string>('')
const schemaFilter = computed(() => {
  if (filterQuery.value === '') return schemaStore.schemas
  const fuse = new Fuse(schemaStore.schemas, {
    threshold: 0.8,
  })
  return fuse.search(filterQuery.value).map((result) => result.item)
})

onMounted(() => {
  if (connectionStore.isConnected) {
    loadSchemas()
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

async function selectTable(schema: string, table: string) {
  await schemaStore.loadTableStructure(schema, table)
  emit('tableSelected', schema, table)
}

function handleDisconnect() {
  connectionStore.disconnect()
  schemaStore.reset()
  emit('disconnect')
}
</script>
