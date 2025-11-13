import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { DatabaseConnection } from '@/types'
import { apiService } from '@/services/api'

export const useConnectionStore = defineStore('connection', () => {
  const connectionData = ref<DatabaseConnection | null>(null)
  const isConnected = ref(false)
  const isConnecting = ref(false)
  const error = ref<string | null>(null)

  const hasConnection = computed(() => isConnected.value && connectionData.value !== null)

  async function testConnection(connection: DatabaseConnection): Promise<boolean> {
    error.value = null
    try {
      const result = await apiService.testConnection(connection)
      return result.success
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'Connection test failed'
      return false
    }
  }

  async function connect(connection: DatabaseConnection): Promise<boolean> {
    isConnecting.value = true
    error.value = null
    try {
      const result = await apiService.connect(connection)
      if (result.success) {
        connectionData.value = connection
        isConnected.value = true
        // Store in localStorage for persistence
        localStorage.setItem('db_connection', JSON.stringify({
          host: connection.host,
          port: connection.port,
          database: connection.database,
          username: connection.username
          // Don't store password in localStorage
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

  async function disconnect(): Promise<void> {
    try {
      await apiService.disconnect()
    } catch (err: any) {
      console.error('Disconnect error:', err)
    } finally {
      connectionData.value = null
      isConnected.value = false
      localStorage.removeItem('db_connection')
    }
  }

  function loadStoredConnection(): DatabaseConnection | null {
    const stored = localStorage.getItem('db_connection')
    if (stored) {
      try {
        return JSON.parse(stored)
      } catch {
        return null
      }
    }
    return null
  }

  return {
    connectionData,
    isConnected,
    isConnecting,
    error,
    hasConnection,
    testConnection,
    connect,
    disconnect,
    loadStoredConnection
  }
})
