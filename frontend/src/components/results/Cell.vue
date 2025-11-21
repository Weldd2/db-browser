<template>
  <td
    :key="`${rowIndex}-${column}`"
    class="px-4 py-2 relative group cursor-pointer hover:bg-accent/50 transition-colors"
    @click="handleSingleClick"
    @dblclick="handleDoubleClick"
  >
    <!-- Display mode (default or expanded) -->
    <div v-if="!isEditing" class="flex items-center gap-2">
      <div
        :class="[
          'flex-1 font-mono text-sm break-words',
          isNull && 'text-muted-foreground italic',
          isExpanded ? '' : 'line-clamp-1'
        ]"
        :title="displayValue"
      >
        {{ displayValue }}
      </div>

      <!-- Expand/Collapse button in column header -->
      <button
        v-if="!isExpanded && displayValue.length > 30"
        class="ml-2 opacity-0 group-hover:opacity-100 transition-opacity text-xs text-muted-foreground hover:text-foreground p-1"
        @click.stop="isExpanded = !isExpanded"
        title="Expand/Collapse"
      >
        ↗
      </button>
      <button
        v-else-if="isExpanded"
        class="ml-2 opacity-100 text-xs text-muted-foreground hover:text-foreground p-1"
        @click.stop="isExpanded = !isExpanded"
        title="Collapse"
      >
        ↙
      </button>

      <!-- Copy indicator -->
      <div
        v-if="showCopyFeedback"
        class="absolute right-2 top-1/2 -translate-y-1/2 text-xs bg-green-500 text-white px-2 py-1 rounded animate-pulse"
      >
        Copié
      </div>
    </div>

    <!-- Edit mode -->
    <div v-else class="flex items-center gap-2">
      <textarea
        v-if="isLargeContent"
        ref="inputRef"
        v-model="editValue"
        class="flex-1 px-2 py-1 border rounded bg-background text-sm font-mono resize-none max-h-32"
        rows="4"
        @keydown.escape="cancelEdit"
        @keydown.ctrl.enter="saveEdit"
        @keydown.meta.enter="saveEdit"
        @click.stop
      />
      <input
        v-else
        ref="inputRef"
        v-model="editValue"
        type="text"
        class="flex-1 px-2 py-1 border rounded bg-background text-sm font-mono"
        @keydown.escape="cancelEdit"
        @keydown.enter="saveEdit"
        @keydown.ctrl.enter="saveEdit"
        @keydown.meta.enter="saveEdit"
        @click.stop
      />

      <!-- Edit actions -->
      <div class="flex gap-1">
        <button
          class="p-1 text-xs bg-green-500 hover:bg-green-600 text-white rounded transition-colors"
          @click.stop="saveEdit"
          title="Save (Enter or Ctrl+Enter)"
        >
          ✓
        </button>
        <button
          class="p-1 text-xs bg-destructive hover:bg-red-600 text-white rounded transition-colors"
          @click.stop="cancelEdit"
          title="Cancel (Escape)"
        >
          ✕
        </button>
      </div>
    </div>
  </td>
</template>

<script setup lang="ts">
import { ref, computed, nextTick } from 'vue'
import { useResultsStore } from '@/stores/results'

interface Props {
  value: any
  column: string
  rowIndex: number
}

const props = defineProps<Props>()

const isEditing = ref(false)
const isExpanded = ref(false)
const editValue = ref('')
const showCopyFeedback = ref(false)
const inputRef = ref<HTMLInputElement | HTMLTextAreaElement | null>(null)

const resultsStore = useResultsStore()

const isNull = computed(() => props.value === null)

const displayValue = computed(() => {
  if (isNull.value) {
    return 'NULL'
  }
  if (typeof props.value === 'boolean') {
    return props.value ? 'true' : 'false'
  }
  if (props.value === undefined) {
    return ''
  }
  const strValue = String(props.value)
  if (isExpanded.value) {
    return strValue
  }
  return strValue.length > 30 ? strValue.substring(0, 30) + '…' : strValue
})

const isLargeContent = computed(() => {
  const value = String(editValue.value)
  return value.length > 50 || value.includes('\n')
})

function handleSingleClick() {
  if (!isEditing.value) {
    // Copy to clipboard
    const valueToCopy = isNull.value ? 'NULL' : String(props.value)
    navigator.clipboard.writeText(valueToCopy)

    showCopyFeedback.value = true
    setTimeout(() => {
      showCopyFeedback.value = false
    }, 1500)
  }
}

async function handleDoubleClick() {
  if (!isEditing.value) {
    isEditing.value = true
    editValue.value = isNull.value ? '' : String(props.value)

    // Focus input after DOM update
    await nextTick()
    inputRef.value?.focus()
    if (inputRef.value instanceof HTMLInputElement) {
      inputRef.value.select()
    }
  }
}

function saveEdit() {
  const newValue = editValue.value.trim() === '' ? null : editValue.value
  resultsStore.updateCell(props.rowIndex, props.column, newValue, props.value)
  isEditing.value = false
}

function cancelEdit() {
  isEditing.value = false
  editValue.value = ''
}
</script>

<style scoped>
/* Smooth transitions */
td {
  transition: background-color 0.2s ease;
}
</style>
