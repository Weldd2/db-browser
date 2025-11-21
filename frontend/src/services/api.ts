import axios, { type AxiosInstance } from 'axios'
import type {
  DatabaseConnection,
  SavedConnection,
  ActiveConnection,
  Schema,
  Table,
  TableStructure,
  QueryResult,
  MultipleQueryResult
} from '@/types'

class ApiService {
  private client: AxiosInstance

  constructor() {
    this.client = axios.create({
      baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
      headers: {
        'Content-Type': 'application/json'
      },
      withCredentials: true
    })
  }

  // Connection endpoints
  async testConnection(
    host: string,
    port: number,
    username: string,
    password: string,
    database?: string
  ): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/test', {
      host,
      port,
      username,
      password,
      database
    })
    return response.data
  }

  async saveConnection(name: string, host: string, port: number): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/save', { name, host, port })
    return response.data
  }

  async getConnections(): Promise<{ [key: string]: SavedConnection }> {
    const response = await this.client.get('/connection/list')
    return response.data.connections
  }

  async saveUser(connectionName: string, username: string, password: string): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/user/save', {
      connectionName,
      username,
      password
    })
    return response.data
  }

  async getUsersForConnection(connectionName: string): Promise<string[]> {
    const response = await this.client.get(`/connection/user/list/${connectionName}`)
    return response.data.users
  }

  async listDatabases(connectionName: string, username: string): Promise<string[]> {
    const response = await this.client.post('/connection/databases', {
      connectionName,
      username
    })
    return response.data.databases
  }

  async activateConnection(connectionName: string, username: string, database: string, tabId?: string): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/activate', {
      connectionName,
      username,
      database,
      tabId
    })
    return response.data
  }

  async switchDatabase(database: string, tabId?: string): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/database/switch', { database, tabId })
    return response.data
  }

  async getActiveConnection(tabId?: string): Promise<ActiveConnection | null> {
    const params = tabId ? { tabId } : {}
    const response = await this.client.get('/connection/active', { params })
    return response.data.connection
  }

  async disconnect(tabId?: string): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/disconnect', { tabId })
    return response.data
  }

  // Schema endpoints
  async getSchemas(tabId?: string): Promise<string[]> {
    const params = tabId ? { tabId } : {}
    const response = await this.client.get('/schemas', { params })
    return response.data.schemas
  }

  async getTables(schema: string, tabId?: string): Promise<Table[]> {
    const params = tabId ? { tabId } : {}
    const response = await this.client.get(`/schemas/${schema}/tables`, { params })
    return response.data.tables
  }

  async getTableStructure(schema: string, table: string, tabId?: string): Promise<TableStructure> {
    const params = tabId ? { tabId } : {}
    const response = await this.client.get(`/tables/${schema}/${table}`, { params })
    return response.data.structure
  }

  // Query endpoint
  async executeQuery(query: string, searchPath?: string, tabId?: string): Promise<QueryResult | MultipleQueryResult> {
    const response = await this.client.post('/query', { query, search_path: searchPath, tabId })
    if (response.data.multiple) {
      return response.data as MultipleQueryResult
    }
    return response.data.result
  }

  // Save row changes
  async saveRowChanges(data: {
    schema: string
    table: string
    updates: Array<{ rowIndex: number; column: string; newValue: any }>
    rows: any[]
    columns: string[]
    primaryKeyColumn?: string
    originalPrimaryKeyValues?: Record<number, any>
    tabId?: string
  }): Promise<{ success: boolean; message: string }> {
    const payload: any = {
      schema: data.schema,
      table: data.table,
      updates: data.updates,
      rows: data.rows,
      columns: data.columns
    }

    // Explicitly include primary_key_column if provided
    if (data.primaryKeyColumn) {
      payload.primary_key_column = data.primaryKeyColumn
    }

    // Include original primary key values if provided
    if (data.originalPrimaryKeyValues) {
      payload.original_primary_key_values = data.originalPrimaryKeyValues
    }

    // Include tabId if provided
    if (data.tabId) {
      payload.tabId = data.tabId
    }

    const response = await this.client.post('/rows/update', payload)
    return response.data
  }
}

export const apiService = new ApiService()
