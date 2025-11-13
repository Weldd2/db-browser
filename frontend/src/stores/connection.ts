import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { SavedConnection, ActiveConnection } from '@/types'
import { apiService } from '@/services/api'
import { useTabsStore } from './tabs'

export const useConnectionStore = defineStore('connection', () => {
  const connections = ref<{ [key: string]: SavedConnection }>({})
  const activeConnections = ref<Map<string, ActiveConnection>>(new Map()) // tabId -> ActiveConnection
  const activeConnection = ref<ActiveConnection | null>(null) // Legacy - current active for compatibility
  const isConnected = ref(false)
  const isConnecting = ref(false)
  const error = ref<string | null>(null)

  const hasConnection = computed(() => isConnected.value && activeConnection.value !== null)

  async function loadConnections() {
    try {
      connections.value = await apiService.getConnections()
    } catch (err: any) {
      console.error('Failed to load connections:', err)
    }
  }

  async function saveConnection(name: string, host: string, port: number): Promise<boolean> {
    error.value = null
    try {
      const result = await apiService.saveConnection(name, host, port)
      if (result.success) {
        await loadConnections()
        return true
      }
      error.value = result.message
      return false
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Failed to save connection'
      return false
    }
  }

  async function saveUser(connectionName: string, username: string, password: string): Promise<boolean> {
    error.value = null
    try {
      const result = await apiService.saveUser(connectionName, username, password)
      if (result.success) {
        await loadConnections()
        return true
      }
      error.value = result.message
      return false
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Failed to save user'
      return false
    }
  }

  async function testConnection(
    host: string,
    port: number,
    username: string,
    password: string,
    database?: string
  ): Promise<boolean> {
    error.value = null
    try {
      const result = await apiService.testConnection(host, port, username, password, database)
      return result.success
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Connection test failed'
      return false
    }
  }

  async function getUsersForConnection(connectionName: string): Promise<string[]> {
    try {
      return await apiService.getUsersForConnection(connectionName)
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Failed to load users'
      return []
    }
  }

  async function listDatabases(connectionName: string, username: string): Promise<string[]> {
    try {
      return await apiService.listDatabases(connectionName, username)
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Failed to list databases'
      return []
    }
  }

  async function activateConnection(connectionName: string, username: string, database: string): Promise<boolean> {
    const tabsStore = useTabsStore()
    const tabId = tabsStore.activeTabId

    isConnecting.value = true
    error.value = null
    try {
      const result = await apiService.activateConnection(connectionName, username, database, tabId || undefined)
      if (result.success) {
        activeConnection.value = { connectionName, username, database }
        isConnected.value = true

        // Store in localStorage
        localStorage.setItem('active_connection', JSON.stringify({
          connectionName,
          username,
          database
        }))

        return true
      }
      error.value = result.message
      return false
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Connection failed'
      return false
    } finally {
      isConnecting.value = false
    }
  }

  async function switchDatabase(database: string): Promise<boolean> {
    const tabsStore = useTabsStore()
    const tabId = tabsStore.activeTabId

    error.value = null
    try {
      const result = await apiService.switchDatabase(database, tabId || undefined)
      if (result.success && activeConnection.value) {
        activeConnection.value.database = database

        // Update localStorage
        localStorage.setItem('active_connection', JSON.stringify(activeConnection.value))

        return true
      }
      error.value = result.message
      return false
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Failed to switch database'
      return false
    }
  }

  async function disconnect(): Promise<void> {
    const tabsStore = useTabsStore()
    const tabId = tabsStore.activeTabId

    try {
      await apiService.disconnect(tabId || undefined)
    } catch (err: any) {
      console.error('Disconnect error:', err)
    } finally {
      activeConnection.value = null
      isConnected.value = false
      localStorage.removeItem('active_connection')
    }
  }

  async function loadActiveConnection(): Promise<void> {
    const stored = localStorage.getItem('active_connection')
    if (stored) {
      try {
        const parsed = JSON.parse(stored)
        activeConnection.value = parsed
        isConnected.value = true
      } catch {
        localStorage.removeItem('active_connection')
      }
    }

    // Also try to fetch from backend
    try {
      const backendConnection = await apiService.getActiveConnection()
      if (backendConnection) {
        activeConnection.value = backendConnection
        isConnected.value = true
      }
    } catch {
      // Ignore errors
    }
  }

  // Tab-specific connection management
  function setTabConnection(tabId: string, connection: ActiveConnection) {
    activeConnections.value.set(tabId, connection)
    // Also set as current active for compatibility
    activeConnection.value = connection
    isConnected.value = true
  }

  function getTabConnection(tabId: string): ActiveConnection | null {
    return activeConnections.value.get(tabId) || null
  }

  function removeTabConnection(tabId: string) {
    activeConnections.value.delete(tabId)
    // If this was the active connection, clear it
    if (activeConnections.value.size === 0) {
      activeConnection.value = null
      isConnected.value = false
    }
  }

  async function activateConnectionForTab(
    tabId: string,
    connectionName: string,
    username: string,
    database: string
  ): Promise<boolean> {
    isConnecting.value = true
    error.value = null
    try {
      const result = await apiService.activateConnection(connectionName, username, database)
      if (result.success) {
        const connection = { connectionName, username, database }
        setTabConnection(tabId, connection)

        // Store in localStorage
        localStorage.setItem('active_connection', JSON.stringify(connection))

        return true
      }
      error.value = result.message
      return false
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Connection failed'
      return false
    } finally {
      isConnecting.value = false
    }
  }

  return {
    connections,
    activeConnection,
    activeConnections,
    isConnected,
    isConnecting,
    error,
    hasConnection,
    loadConnections,
    saveConnection,
    saveUser,
    testConnection,
    getUsersForConnection,
    listDatabases,
    activateConnection,
    switchDatabase,
    disconnect,
    loadActiveConnection,
    setTabConnection,
    getTabConnection,
    removeTabConnection,
    activateConnectionForTab
  }
})
