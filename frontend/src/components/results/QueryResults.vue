<template>
  <div class="h-full flex flex-col bg-card results">
    <!-- Header -->
    <div class="px-4 py-2 border-b flex items-center justify-between">
      <h3 class="text-sm font-semibold">Résultats</h3>
      <div class="flex items-center gap-2">
        <Button
          v-if="queryStore.queryHistory.length > 0"
          @click="showHistory = !showHistory"
          variant="outline"
          size="sm"
        >
          Historique
        </Button>
      </div>
    </div>

    <!-- Results or Message -->
    <div class="flex-1 overflow-auto">
      <!-- Loading state -->
      <div v-if="queryStore.isExecuting" class="p-8 text-center text-muted-foreground">
        Exécution de la requête...
      </div>

      <!-- Error state -->
      <div v-else-if="queryStore.error" class="p-4">
        <Card class="border-destructive">
          <CardHeader>
            <CardTitle class="text-destructive">Erreur</CardTitle>
          </CardHeader>
          <CardContent>
            <pre class="text-sm text-destructive whitespace-pre-wrap">{{ queryStore.error }}</pre>
          </CardContent>
        </Card>
      </div>

      <!-- Success state with results -->
      <div v-else-if="queryStore.queryResult">
        <!-- Multiple queries results -->
        <div
          v-if="'multiple' in queryStore.queryResult && queryStore.queryResult.multiple"
          class="p-4 space-y-4"
        >
          <div
            v-for="(result, index) in queryStore.queryResult.results"
            :key="index"
            class="border rounded-lg overflow-auto"
          >
            <div class="bg-muted px-4 py-2 flex items-center justify-between">
              <span class="text-xs font-mono">Requête #{{ index + 1 }}</span>
              <span
                class="text-xs font-semibold"
                :class="result.success ? 'text-green-600' : 'text-destructive'"
              >
                {{ result.success ? '✓ Succès' : '✗ Erreur' }}
              </span>
            </div>
            <div class="p-4">
              <pre class="text-xs bg-muted/50 p-2 rounded mb-3">{{ result.query }}</pre>

              <!-- Success result -->
              <div v-if="result.success && result.result">
                <!-- SELECT result -->
                <div v-if="result.result.type === 'select' && result.result.rows">
                  <div class="max-h-64 overflow-auto border rounded">
                    <table class="w-max min-w-full text-sm">
                      <thead class="bg-muted sticky top-0">
                        <tr>
                          <th
                            v-for="column in result.result.columns"
                            :key="column"
                            class="px-4 py-2 text-left font-semibold border-b whitespace-nowrap"
                          >
                            {{ column }}
                          </th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr
                          v-for="(row, rowIndex) in result.result.rows"
                          :key="rowIndex"
                          class="hover:bg-muted/50 border-b"
                        >
                          <td
                            v-for="column in result.result.columns"
                            :key="column"
                            class="px-4 py-2 whitespace-nowrap"
                          >
                            <span v-if="row[column] === null" class="text-muted-foreground italic"
                              >NULL</span
                            >
                            <span v-else-if="typeof row[column] === 'boolean'">
                              {{ row[column] ? 'true' : 'false' }}
                            </span>
                            <span v-else>{{ row[column] }}</span>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <p class="text-xs text-muted-foreground mt-2">
                    {{ result.result.row_count }} ligne(s) - {{ result.result.execution_time }}ms
                  </p>
                </div>

                <!-- Other query types -->
                <div v-else>
                  <p class="text-sm text-green-600">{{ result.result.message }}</p>
                  <p class="text-xs text-muted-foreground mt-1">
                    {{ result.result.execution_time }}ms
                  </p>
                </div>
              </div>

              <!-- Error result -->
              <div v-else-if="!result.success">
                <p class="text-sm text-destructive">{{ result.error }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Single query - SELECT results (table) -->
        <div v-else-if="queryStore.queryResult.type === 'select' && queryStore.queryResult.rows">
          <table class="w-max min-w-full text-sm">
            <thead class="bg-muted sticky top-0">
              <tr>
                <th
                  v-for="column in queryStore.queryResult.columns"
                  :key="column"
                  class="px-4 py-2 text-left font-semibold border-b whitespace-nowrap"
                >
                  {{ column }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, index) in queryStore.queryResult.rows"
                :key="index"
                class="hover:bg-muted/50 border-b"
              >
                <td
                  v-for="column in queryStore.queryResult.columns"
                  :key="column"
                  class="px-4 py-2 whitespace-nowrap"
                >
                  <span v-if="row[column] === null" class="text-muted-foreground italic">NULL</span>
                  <span v-else-if="typeof row[column] === 'boolean'">
                    {{ row[column] ? 'true' : 'false' }}
                  </span>
                  <span v-else>{{ row[column] }}</span>
                </td>
              </tr>
            </tbody>
          </table>

          <div
            v-if="queryStore.queryResult.rows.length === 0"
            class="p-8 text-center text-muted-foreground"
          >
            Aucun résultat
          </div>
        </div>

        <!-- Single query - Other query types (INSERT, UPDATE, DELETE, etc.) -->
        <div v-else class="p-8">
          <Card class="border-green-500">
            <CardHeader>
              <CardTitle class="text-green-600">Succès</CardTitle>
            </CardHeader>
            <CardContent>
              <p class="text-sm">
                {{ queryStore.queryResult.message || 'Requête exécutée avec succès' }}
              </p>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- No results yet -->
      <div v-else class="p-8 text-center text-muted-foreground">Aucune requête exécutée</div>
    </div>

    <!-- History Dialog -->
    <Dialog :open="showHistory" @update:open="showHistory = $event">
      <DialogContent class="max-w-2xl max-h-[80vh] flex flex-col">
        <DialogHeader>
          <DialogTitle>Historique des requêtes</DialogTitle>
          <DialogDescription> Les 50 dernières requêtes exécutées </DialogDescription>
        </DialogHeader>
        <ScrollArea style="overflow: auto !important" class="flex-1 pr-4">
          <div class="space-y-3">
            <Card
              v-for="item in queryStore.queryHistory"
              :key="item.id"
              class="cursor-pointer hover:bg-accent"
              @click="selectHistoryItem(item)"
            >
              <CardHeader class="py-3">
                <div class="flex items-center justify-between">
                  <span
                    class="text-xs font-semibold"
                    :class="item.success ? 'text-green-600' : 'text-destructive'"
                  >
                    {{ item.success ? '✓ Succès' : '✗ Erreur' }}
                  </span>
                  <span class="text-xs text-muted-foreground">
                    {{ formatDate(item.timestamp) }} - {{ item.execution_time }}ms
                  </span>
                </div>
              </CardHeader>
              <CardContent class="pt-0">
                <pre class="text-xs bg-muted p-2 rounded overflow-x-auto">{{ item.query }}</pre>
                <div v-if="item.error" class="mt-2 text-xs text-destructive">{{ item.error }}</div>
              </CardContent>
            </Card>
          </div>
        </ScrollArea>
      </DialogContent>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useQueryStore } from '@/stores/query'
import type { QueryHistoryItem } from '@/types'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { ScrollArea } from '@/components/ui/scroll-area'

const queryStore = useQueryStore()
const showHistory = ref(false)

const emit = defineEmits<{
  selectQuery: [query: string]
}>()

function formatDate(date: Date): string {
  return new Intl.DateTimeFormat('fr-FR', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  }).format(date)
}

function selectHistoryItem(item: QueryHistoryItem) {
  emit('selectQuery', item.query)
  showHistory.value = false
}
</script>
