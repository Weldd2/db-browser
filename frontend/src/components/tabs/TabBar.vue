<template>
  <div class="flex items-center border-b bg-card h-10 px-2 gap-1 overflow-x-auto">
    <!-- Tab items -->
    <div
      v-for="tab in tabsStore.tabs"
      :key="tab.id"
      class="flex items-center gap-2 px-3 py-1.5 rounded-t-md cursor-pointer min-w-[120px] max-w-[200px] group transition-colors"
      :class="
        tab.id === tabsStore.activeTabId
          ? 'bg-background text-foreground border-t border-x'
          : 'bg-muted/50 text-muted-foreground hover:bg-muted'
      "
      @click="tabsStore.switchTab(tab.id)"
    >
      <!-- Connection indicator -->
      <span v-if="tab.connection" class="text-xs">🔗</span>
      <span v-else class="text-xs">📝</span>

      <!-- Tab title -->
      <span class="text-sm truncate flex-1">{{ tab.title }}</span>

      <!-- Close button -->
      <button
        v-if="tabsStore.tabs.length > 1"
        @click.stop="closeTab(tab.id)"
        class="opacity-0 group-hover:opacity-100 hover:bg-destructive/20 rounded px-1 transition-opacity"
        :class="tab.id === tabsStore.activeTabId ? 'opacity-100' : ''"
      >
        <span class="text-xs">✕</span>
      </button>
    </div>

    <!-- New tab button -->
    <button
      @click="createNewTab"
      class="flex items-center justify-center w-8 h-8 rounded hover:bg-accent transition-colors ml-1"
      title="New Query Tab"
    >
      <span class="text-lg">+</span>
    </button>
  </div>
</template>

<script setup lang="ts">
import { useTabsStore } from '@/stores/tabs'
import { useConnectionStore } from '@/stores/connection'

const tabsStore = useTabsStore()
const connectionStore = useConnectionStore()

function createNewTab() {
  // Create a new empty tab (user will need to connect)
  tabsStore.createQueryTab(null)
}

function closeTab(tabId: string) {
  tabsStore.closeTab(tabId)
}
</script>
