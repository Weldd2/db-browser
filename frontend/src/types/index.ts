export interface DatabaseConnection {
  host: string
  port: number
  database: string
  username: string
  password: string
}

export interface SavedConnection {
  name: string
  host: string
  port: number
  users: string[]
}

export interface ActiveConnection {
  connectionName: string
  username: string
  database: string
}

export interface Schema {
  name: string
}

export interface Table {
  name: string
  column_count: number
}

export interface Column {
  name: string
  type: string
  length: number | null
  nullable: boolean
  default: string | null
}

export interface Constraint {
  name: string
  type: string
  column: string
  foreign_table_schema: string | null
  foreign_table: string | null
  foreign_column: string | null
}

export interface Index {
  name: string
  column: string
  unique: boolean
  primary: boolean
}

export interface TableStructure {
  schema: string
  table: string
  columns: Column[]
  constraints: Constraint[]
  indexes: Index[]
}

export interface QueryResult {
  type: 'select' | 'insert' | 'update' | 'delete' | 'other'
  rows?: any[]
  row_count?: number
  affected_rows?: number
  execution_time: number
  columns?: string[]
  message?: string
}

export interface MultipleQueryResultItem {
  success: boolean
  query: string
  result?: QueryResult
  error?: string
}

export interface MultipleQueryResult {
  multiple: true
  total_execution_time: number
  results: MultipleQueryResultItem[]
}

export interface QueryHistoryItem {
  id: string
  query: string
  timestamp: Date
  execution_time: number
  success: boolean
  error?: string
}
