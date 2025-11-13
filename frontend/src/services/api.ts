import axios, { type AxiosInstance } from 'axios'
import type {
  DatabaseConnection,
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
  async testConnection(connection: DatabaseConnection): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/test', connection)
    return response.data
  }

  async connect(connection: DatabaseConnection): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/connect', connection)
    return response.data
  }

  async disconnect(): Promise<{ success: boolean; message: string }> {
    const response = await this.client.post('/connection/disconnect')
    return response.data
  }

  // Schema endpoints
  async getSchemas(): Promise<string[]> {
    const response = await this.client.get('/schemas')
    return response.data.schemas
  }

  async getTables(schema: string): Promise<Table[]> {
    const response = await this.client.get(`/schemas/${schema}/tables`)
    return response.data.tables
  }

  async getTableStructure(schema: string, table: string): Promise<TableStructure> {
    const response = await this.client.get(`/tables/${schema}/${table}`)
    return response.data.structure
  }

  // Query endpoint
  async executeQuery(query: string, searchPath?: string): Promise<QueryResult | MultipleQueryResult> {
    const response = await this.client.post('/query', { query, search_path: searchPath })
    if (response.data.multiple) {
      return response.data as MultipleQueryResult
    }
    return response.data.result
  }
}

export const apiService = new ApiService()
