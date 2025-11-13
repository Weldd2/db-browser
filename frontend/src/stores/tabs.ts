import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { ActiveConnection, Table, TableStructure, QueryResult } from '@/types'

export interface TabSchemaState {
  schemas: string[]
  tables: Map<string, Table[]>
  currentSchema: string | null
  currentTable: Table | null
  tableStructure: TableStructure | null
  isLoading: boolean
  error: string | null
}

export interface TabQueryState {
  currentQuery: string
  results: QueryResult | null
  isExecuting: boolean
  error: string | null
}

export interface Tab {
  id: string
  type: 'connection' | 'query'
  title: string
  connection: ActiveConnection | null
  isConnected: boolean
  // Per-tab state
  schemaState: TabSchemaState
  queryState: TabQueryState
  createdAt: Date
}

export const useTabsStore = defineStore('tabs', () => {
  const tabs = ref<Tab[]>([])
  const activeTabId = ref<string | null>(null)

  const activeTab = computed(() => {
    return tabs.value.find(tab => tab.id === activeTabId.value) || null
  })

  function createEmptySchemaState(): TabSchemaState {
    return {
      schemas: [],
      tables: new Map(),
      currentSchema: null,
      currentTable: null,
      tableStructure: null,
      isLoading: false,
      error: null
    }
  }

  function createEmptyQueryState(): TabQueryState {
    return {
      currentQuery: '',
      results: null,
      isExecuting: false,
      error: null
    }
  }

  // Load tabs from localStorage on init
  function loadTabs() {
    const storedTabs = localStorage.getItem('tabs')
    const storedActiveTabId = localStorage.getItem('activeTabId')

    if (storedTabs) {
      try {
        const parsed = JSON.parse(storedTabs)
        tabs.value = parsed.map((tab: any) => ({
          ...tab,
          createdAt: new Date(tab.createdAt),
          schemaState: {
            ...tab.schemaState,
            tables: new Map(Object.entries(tab.schemaState?.tables || {}))
          },
          queryState: tab.queryState || createEmptyQueryState()
        }))
      } catch {
        tabs.value = []
      }
    }

    if (storedActiveTabId) {
      activeTabId.value = storedActiveTabId
    }

    // If no tabs exist, create a default query tab
    if (tabs.value.length === 0) {
      createQueryTab()
    }
  }

  function saveTabs() {
    // Convert tabs to serializable format
    const serializable = tabs.value.map(tab => ({
      ...tab,
      schemaState: {
        ...tab.schemaState,
        tables: Object.fromEntries(tab.schemaState.tables)
      }
    }))
    localStorage.setItem('tabs', JSON.stringify(serializable))
    if (activeTabId.value) {
      localStorage.setItem('activeTabId', activeTabId.value)
    }
  }

  function generateId(): string {
    return `tab_${Date.now()}_${Math.random().toString(36).substring(2, 9)}`
  }

  function createConnectionTab(connection: ActiveConnection): string {
    const id = generateId()
    const tab: Tab = {
      id,
      type: 'connection',
      title: `${connection.connectionName} - ${connection.database}`,
      connection,
      isConnected: true,
      schemaState: createEmptySchemaState(),
      queryState: createEmptyQueryState(),
      createdAt: new Date()
    }
    tabs.value.push(tab)
    activeTabId.value = id
    saveTabs()
    return id
  }

  function createQueryTab(connection: ActiveConnection | null = null): string {
    const id = generateId()
    const tab: Tab = {
      id,
      type: 'query',
      title: connection ? `Query - ${connection.database}` : 'New Tab',
      connection,
      isConnected: !!connection,
      schemaState: createEmptySchemaState(),
      queryState: createEmptyQueryState(),
      createdAt: new Date()
    }
    tabs.value.push(tab)
    activeTabId.value = id
    saveTabs()
    return id
  }

  function closeTab(tabId: string) {
    const index = tabs.value.findIndex(tab => tab.id === tabId)
    if (index === -1) return

    tabs.value.splice(index, 1)

    // If closing active tab, switch to another
    if (activeTabId.value === tabId) {
      if (tabs.value.length > 0) {
        // Switch to previous tab or first tab
        const newIndex = Math.max(0, index - 1)
        activeTabId.value = tabs.value[newIndex].id
      } else {
        // No tabs left, create a new one
        createQueryTab()
      }
    }

    saveTabs()
  }

  function switchTab(tabId: string) {
    const tab = tabs.value.find(t => t.id === tabId)
    if (tab) {
      activeTabId.value = tabId
      saveTabs()
    }
  }

  function updateTabConnection(tabId: string, connection: ActiveConnection) {
    const tab = tabs.value.find(t => t.id === tabId)
    if (tab) {
      tab.connection = connection
      tab.isConnected = true
      tab.title = `${connection.connectionName} - ${connection.database}`
      saveTabs()
    }
  }

  function disconnectTab(tabId: string) {
    const tab = tabs.value.find(t => t.id === tabId)
    if (tab) {
      tab.connection = null
      tab.isConnected = false
      tab.title = 'New Tab'
      tab.schemaState = createEmptySchemaState()
      saveTabs()
    }
  }

  function updateTabQuery(tabId: string, query: string) {
    const tab = tabs.value.find(t => t.id === tabId)
    if (tab) {
      tab.queryState.currentQuery = query
      saveTabs()
    }
  }

  function updateTabTitle(tabId: string, title: string) {
    const tab = tabs.value.find(t => t.id === tabId)
    if (tab) {
      tab.title = title
      saveTabs()
    }
  }

  function getTabConnection(tabId: string): ActiveConnection | null {
    const tab = tabs.value.find(t => t.id === tabId)
    return tab?.connection || null
  }

  function getTabQuery(tabId: string): string {
    const tab = tabs.value.find(t => t.id === tabId)
    return tab?.queryState.currentQuery || ''
  }

  // Schema state management
  function updateTabSchemaState(tabId: string, update: Partial<TabSchemaState>) {
    const tab = tabs.value.find(t => t.id === tabId)
    if (tab) {
      tab.schemaState = { ...tab.schemaState, ...update }
      saveTabs()
    }
  }

  function getTabSchemaState(tabId: string): TabSchemaState | null {
    const tab = tabs.value.find(t => t.id === tabId)
    return tab?.schemaState || null
  }

  // Query state management
  function updateTabQueryState(tabId: string, update: Partial<TabQueryState>) {
    const tab = tabs.value.find(t => t.id === tabId)
    if (tab) {
      tab.queryState = { ...tab.queryState, ...update }
      saveTabs()
    }
  }

  function getTabQueryState(tabId: string): TabQueryState | null {
    const tab = tabs.value.find(t => t.id === tabId)
    return tab?.queryState || null
  }

  function reset() {
    tabs.value = []
    activeTabId.value = null
    localStorage.removeItem('tabs')
    localStorage.removeItem('activeTabId')
    createQueryTab()
  }

  // Initialize tabs on store creation
  loadTabs()

  return {
    tabs,
    activeTabId,
    activeTab,
    createConnectionTab,
    createQueryTab,
    closeTab,
    switchTab,
    updateTabConnection,
    disconnectTab,
    updateTabQuery,
    updateTabTitle,
    getTabConnection,
    getTabQuery,
    updateTabSchemaState,
    getTabSchemaState,
    updateTabQueryState,
    getTabQueryState,
    reset,
    loadTabs
  }
})
