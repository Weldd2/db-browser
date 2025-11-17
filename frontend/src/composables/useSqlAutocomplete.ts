import { computed } from 'vue'
import { autocompletion, type CompletionContext, type CompletionResult } from '@codemirror/autocomplete'
import { useSchemaStore } from '@/stores/schema'

/**
 * Mots-clés SQL PostgreSQL pour l'autocomplétion
 */
const SQL_KEYWORDS = [
  // DML
  'SELECT', 'INSERT', 'UPDATE', 'DELETE', 'FROM', 'WHERE', 'JOIN', 'INNER JOIN',
  'LEFT JOIN', 'RIGHT JOIN', 'FULL JOIN', 'ON', 'AS', 'GROUP BY', 'HAVING',
  'ORDER BY', 'LIMIT', 'OFFSET', 'UNION', 'UNION ALL', 'INTERSECT', 'EXCEPT',

  // DDL
  'CREATE', 'ALTER', 'DROP', 'TABLE', 'INDEX', 'VIEW', 'SCHEMA', 'DATABASE',
  'SEQUENCE', 'FUNCTION', 'TRIGGER', 'CONSTRAINT', 'PRIMARY KEY', 'FOREIGN KEY',
  'UNIQUE', 'CHECK', 'DEFAULT', 'NOT NULL', 'NULL', 'REFERENCES',

  // Types de données
  'INTEGER', 'BIGINT', 'SMALLINT', 'SERIAL', 'BIGSERIAL', 'NUMERIC', 'DECIMAL',
  'REAL', 'DOUBLE PRECISION', 'VARCHAR', 'CHAR', 'TEXT', 'BOOLEAN', 'DATE',
  'TIMESTAMP', 'TIME', 'INTERVAL', 'JSON', 'JSONB', 'UUID', 'ARRAY',

  // Fonctions et opérateurs
  'COUNT', 'SUM', 'AVG', 'MIN', 'MAX', 'DISTINCT', 'EXISTS', 'IN', 'BETWEEN',
  'LIKE', 'ILIKE', 'SIMILAR TO', 'AND', 'OR', 'NOT', 'IS', 'IS NULL',
  'IS NOT NULL', 'CASE', 'WHEN', 'THEN', 'ELSE', 'END', 'CAST', 'COALESCE',
  'NULLIF', 'GREATEST', 'LEAST',

  // Transactions et contrôle
  'BEGIN', 'COMMIT', 'ROLLBACK', 'SAVEPOINT', 'GRANT', 'REVOKE',

  // Fenêtrage
  'OVER', 'PARTITION BY', 'ROW_NUMBER', 'RANK', 'DENSE_RANK', 'LEAD', 'LAG',

  // CTE
  'WITH', 'RECURSIVE', 'RETURNING',

  // Autres
  'TRUE', 'FALSE', 'CASCADE', 'RESTRICT', 'SET', 'RESET',
]

/**
 * Crée une fonction d'autocomplétion SQL basée sur le contexte actuel
 */
export function useSqlAutocomplete() {
  const schemaStore = useSchemaStore()

  /**
   * Récupère les tables du schéma sélectionné en priorité, puis toutes les autres
   */
  const availableTables = computed(() => {
    const currentSchema = schemaStore.currentSchema
    const priorityTables: Array<{ label: string; type: string; schema: string; boost: number }> = []
    const otherTables: Array<{ label: string; type: string; schema: string; boost: number }> = []

    schemaStore.tables.forEach((tables, schema) => {
      tables.forEach(table => {
        const tableItem = {
          label: table.name,
          type: 'table',
          schema: schema,
          boost: schema === currentSchema ? 6 : 4
        }

        if (schema === currentSchema) {
          priorityTables.push(tableItem)
        } else {
          otherTables.push(tableItem)
        }
      })
    })

    return [...priorityTables, ...otherTables]
  })

  /**
   * Récupère toutes les colonnes de la table actuellement sélectionnée
   */
  const availableColumns = computed(() => {
    if (!schemaStore.tableStructure) return []

    return schemaStore.tableStructure.columns.map(col => ({
      label: col.column_name,
      type: 'column',
      dataType: col.data_type,
      detail: col.data_type
    }))
  })

  /**
   * Fonction de complétion SQL personnalisée
   */
  function sqlCompletions(context: CompletionContext): CompletionResult | null {
    const word = context.matchBefore(/\w*/)
    if (!word || (word.from === word.to && !context.explicit)) {
      return null
    }

    const options: Array<{
      label: string
      type: string
      detail?: string
      boost?: number
    }> = []

    // Ajouter les mots-clés SQL
    SQL_KEYWORDS.forEach(keyword => {
      options.push({
        label: keyword,
        type: 'keyword',
        boost: 1
      })
    })

    // Ajouter les noms de schémas
    schemaStore.schemas.forEach(schema => {
      options.push({
        label: schema,
        type: 'namespace',
        detail: 'schema',
        boost: 3
      })
    })

    // Ajouter les tables (avec boost selon le schéma sélectionné)
    availableTables.value.forEach(table => {
      options.push({
        label: table.label,
        type: table.type,
        detail: `${table.schema}.${table.label}`,
        boost: table.boost
      })
    })

    // Ajouter les colonnes de la table courante
    availableColumns.value.forEach(col => {
      options.push({
        label: col.label,
        type: col.type,
        detail: col.detail,
        boost: 5
      })
    })

    return {
      from: word.from,
      options,
      validFor: /^\w*$/
    }
  }

  /**
   * Extension CodeMirror pour l'autocomplétion
   */
  const autocompleteExtension = autocompletion({
    override: [sqlCompletions],
    activateOnTyping: true,
    closeOnBlur: true,
    maxRenderedOptions: 50,
    defaultKeymap: true,
  })

  return {
    autocompleteExtension,
    availableTables,
    availableColumns
  }
}
