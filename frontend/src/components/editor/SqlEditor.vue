<template>
  <div class="h-full flex flex-col bg-card">
    <!-- Toolbar -->
    <div class="flex items-center justify-between px-4 py-2 border-b">
      <div class="flex items-center gap-3">
        <Combobox v-model="selectedSchema" v-model:open="isSchemaComboboxOpen" v-model:search-term="schemaSearchQuery">
          <ComboboxAnchor as-child>
            <ComboboxTrigger class="w-[200px] justify-between">
              {{ selectedSchema || 'Sélectionner un schéma' }}
            </ComboboxTrigger>
          </ComboboxAnchor>
          <ComboboxList>
            <ComboboxInput placeholder="Rechercher un schéma..." class="h-9" />
            <ComboboxEmpty>Aucun schéma trouvé</ComboboxEmpty>
            <ComboboxItem
              v-for="schema in filteredSchemas"
              :key="schema"
              :value="schema"
            >
              {{ schema }}
            </ComboboxItem>
          </ComboboxList>
        </Combobox>
        <Button
          @click="executeQuery"
          :disabled="queryStore.isExecuting || !queryStore.currentQuery.trim()"
          size="sm"
          class="bg-green-600 hover:bg-green-700"
        >
          {{ queryStore.isExecuting ? 'Exécution...' : 'Exécuter' }}
        </Button>
        <span class="text-xs text-muted-foreground">Ctrl+Enter pour exécuter</span>
      </div>
      <div class="flex items-center gap-3">
        <Label class="flex items-center gap-2 text-sm cursor-pointer">
          <input v-model="vimModeEnabled" type="checkbox" class="rounded border-input" />
          Mode Vim
        </Label>
      </div>
    </div>

    <!-- Editor -->
    <div ref="editorContainer" class="flex-1 overflow-auto bg-background"></div>

    <!-- Status bar -->
    <div class="px-4 py-2 border-t text-xs text-muted-foreground">
      <div v-if="queryStore.queryResult" class="flex items-center gap-4">
        <!-- Multiple queries -->
        <template v-if="'multiple' in queryStore.queryResult && queryStore.queryResult.multiple">
          <span>
            {{ queryStore.queryResult.results.length }} requête(s) exécutée(s)
          </span>
          <span>
            Temps total: {{ queryStore.queryResult.total_execution_time }}ms
          </span>
          <span
            :class="queryStore.queryResult.results.every(r => r.success) ? 'text-green-600' : 'text-destructive'"
          >
            {{ queryStore.queryResult.results.filter(r => r.success).length }} succès,
            {{ queryStore.queryResult.results.filter(r => !r.success).length }} erreur(s)
          </span>
        </template>

        <!-- Single query -->
        <template v-else>
          <span> Dernière exécution: {{ queryStore.queryResult.execution_time }}ms </span>
          <span v-if="queryStore.queryResult.row_count !== undefined">
            {{ queryStore.queryResult.row_count }} ligne(s)
          </span>
          <span v-if="queryStore.queryResult.affected_rows !== undefined">
            {{ queryStore.queryResult.affected_rows }} ligne(s) affectée(s)
          </span>
        </template>
      </div>
      <div v-if="queryStore.error" class="text-destructive">
        {{ queryStore.error }}
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch, computed } from 'vue'
import { EditorView, keymap } from '@codemirror/view'
import { EditorState } from '@codemirror/state'
import { sql, PostgreSQL } from '@codemirror/lang-sql'
import { defaultKeymap, indentWithTab } from '@codemirror/commands'
import { vim } from '@replit/codemirror-vim'
import { oneDark } from '@codemirror/theme-one-dark'
import { useQueryStore } from '@/stores/query'
import { useSchemaStore } from '@/stores/schema'
import { useSqlAutocomplete } from '@/composables/useSqlAutocomplete'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import {
  Combobox,
  ComboboxAnchor,
  ComboboxInput,
  ComboboxList,
  ComboboxItem,
  ComboboxEmpty,
  ComboboxTrigger,
} from '@/components/ui/combobox'

const queryStore = useQueryStore()
const schemaStore = useSchemaStore()
const { autocompleteExtension } = useSqlAutocomplete()
const editorContainer = ref<HTMLElement | null>(null)
const vimModeEnabled = ref(false)
const schemaSearchQuery = ref('')
const isSchemaComboboxOpen = ref(false)

const selectedSchema = computed({
  get: () => schemaStore.currentSchema || '',
  set: (value: string) => {
    if (value && value !== schemaStore.currentSchema) {
      schemaStore.loadTables(value)
      queryStore.setSearchPath(value)
    }
  }
})

const filteredSchemas = computed(() => {
  if (!schemaSearchQuery.value) {
    return schemaStore.schemas
  }
  const query = schemaSearchQuery.value.toLowerCase()
  return schemaStore.schemas.filter(schema => schema.toLowerCase().includes(query))
})

let editorView: EditorView | null = null

onMounted(() => {
  if (!editorContainer.value) return

  const extensions = [
    sql({ dialect: PostgreSQL }),
    oneDark,
    autocompleteExtension,
    EditorView.updateListener.of((update) => {
      if (update.docChanged) {
        queryStore.setCurrentQuery(update.state.doc.toString())
      }
    }),
  ]

  // Add vim mode if enabled (before custom keymaps to allow overriding)
  if (vimModeEnabled.value) {
    extensions.push(vim())
  }

  // Custom keymaps come AFTER vim mode to ensure they have priority
  extensions.push(
    keymap.of([
      {
        key: 'Ctrl-Enter',
        run: () => {
          executeQuery()
          return true
        },
      },
      {
        key: 'Cmd-Enter',
        run: () => {
          executeQuery()
          return true
        },
      },
    ])
  )

  // Default keymaps come last
  extensions.push(keymap.of([...defaultKeymap, indentWithTab]))

  const startState = EditorState.create({
    doc: queryStore.currentQuery || 'SELECT * FROM ',
    extensions,
  })

  editorView = new EditorView({
    state: startState,
    parent: editorContainer.value,
  })

  // Load query history
  queryStore.loadHistory()
})

onUnmounted(() => {
  editorView?.destroy()
})

// Watch for external query changes (tab switching)
watch(() => queryStore.currentQuery, (newQuery) => {
  if (!editorView) return
  const currentDoc = editorView.state.doc.toString()

  // Only update if the query is different from current editor content
  if (newQuery !== currentDoc) {
    const transaction = editorView.state.update({
      changes: { from: 0, to: currentDoc.length, insert: newQuery }
    })
    editorView.dispatch(transaction)
  }
})

watch(vimModeEnabled, (enabled) => {
  if (!editorView) return

  const currentDoc = editorView.state.doc.toString()
  const extensions = [
    sql({ dialect: PostgreSQL }),
    oneDark,
    autocompleteExtension,
    EditorView.updateListener.of((update) => {
      if (update.docChanged) {
        queryStore.setCurrentQuery(update.state.doc.toString())
      }
    }),
  ]

  // Add vim mode if enabled (before custom keymaps to allow overriding)
  if (enabled) {
    extensions.push(vim())
  }

  // Custom keymaps come AFTER vim mode to ensure they have priority
  extensions.push(
    keymap.of([
      {
        key: 'Ctrl-Enter',
        run: () => {
          executeQuery()
          return true
        },
      },
      {
        key: 'Cmd-Enter',
        run: () => {
          executeQuery()
          return true
        },
      },
    ])
  )

  // Default keymaps come last
  extensions.push(keymap.of([...defaultKeymap, indentWithTab]))

  const newState = EditorState.create({
    doc: currentDoc,
    extensions,
  })

  editorView.setState(newState)
})

async function executeQuery() {
  if (!queryStore.currentQuery.trim()) return
  await queryStore.executeQuery(queryStore.currentQuery)
}
</script>

<style scoped>
:deep(.cm-editor) {
  height: 100%;
  font-size: 14px;
}

:deep(.cm-scroller) {
  overflow: auto;
}

:deep(.cm-content) {
  padding: 10px 0;
}

:deep(.cm-line) {
  padding: 0 10px;
}
</style>
