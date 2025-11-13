import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

interface FavoriteKey {
  connectionName: string
  username: string
  database?: string
  schema?: string
}

export const useFavoritesStore = defineStore('favorites', () => {
  const favoriteDatabases = ref<Set<string>>(new Set())
  const favoriteSchemas = ref<Set<string>>(new Set())

  // Load favorites from localStorage on init
  function loadFavorites() {
    const storedDatabases = localStorage.getItem('favorite_databases')
    const storedSchemas = localStorage.getItem('favorite_schemas')

    if (storedDatabases) {
      try {
        favoriteDatabases.value = new Set(JSON.parse(storedDatabases))
      } catch {
        favoriteDatabases.value = new Set()
      }
    }

    if (storedSchemas) {
      try {
        favoriteSchemas.value = new Set(JSON.parse(storedSchemas))
      } catch {
        favoriteSchemas.value = new Set()
      }
    }
  }

  function saveFavorites() {
    localStorage.setItem('favorite_databases', JSON.stringify([...favoriteDatabases.value]))
    localStorage.setItem('favorite_schemas', JSON.stringify([...favoriteSchemas.value]))
  }

  function buildDatabaseKey(connectionName: string, username: string, database: string): string {
    return `${connectionName}::${username}::${database}`
  }

  function buildSchemaKey(connectionName: string, username: string, database: string, schema: string): string {
    return `${connectionName}::${username}::${database}::${schema}`
  }

  function toggleDatabaseFavorite(connectionName: string, username: string, database: string) {
    const key = buildDatabaseKey(connectionName, username, database)
    if (favoriteDatabases.value.has(key)) {
      favoriteDatabases.value.delete(key)
    } else {
      favoriteDatabases.value.add(key)
    }
    saveFavorites()
  }

  function toggleSchemaFavorite(connectionName: string, username: string, database: string, schema: string) {
    const key = buildSchemaKey(connectionName, username, database, schema)
    if (favoriteSchemas.value.has(key)) {
      favoriteSchemas.value.delete(key)
    } else {
      favoriteSchemas.value.add(key)
    }
    saveFavorites()
  }

  function isDatabaseFavorite(connectionName: string, username: string, database: string): boolean {
    const key = buildDatabaseKey(connectionName, username, database)
    return favoriteDatabases.value.has(key)
  }

  function isSchemaFavorite(connectionName: string, username: string, database: string, schema: string): boolean {
    const key = buildSchemaKey(connectionName, username, database, schema)
    return favoriteSchemas.value.has(key)
  }

  function sortWithFavorites<T>(
    items: T[],
    getKey: (item: T) => string,
    favoriteSet: Set<string>
  ): T[] {
    return [...items].sort((a, b) => {
      const aIsFav = favoriteSet.has(getKey(a))
      const bIsFav = favoriteSet.has(getKey(b))

      if (aIsFav && !bIsFav) return -1
      if (!aIsFav && bIsFav) return 1
      return 0
    })
  }

  function sortDatabasesWithFavorites(
    databases: string[],
    connectionName: string,
    username: string
  ): string[] {
    return sortWithFavorites(
      databases,
      (db) => buildDatabaseKey(connectionName, username, db),
      favoriteDatabases.value
    )
  }

  function sortSchemasWithFavorites(
    schemas: string[],
    connectionName: string,
    username: string,
    database: string
  ): string[] {
    return sortWithFavorites(
      schemas,
      (schema) => buildSchemaKey(connectionName, username, database, schema),
      favoriteSchemas.value
    )
  }

  // Initialize favorites on store creation
  loadFavorites()

  return {
    favoriteDatabases,
    favoriteSchemas,
    toggleDatabaseFavorite,
    toggleSchemaFavorite,
    isDatabaseFavorite,
    isSchemaFavorite,
    sortDatabasesWithFavorites,
    sortSchemasWithFavorites,
    loadFavorites
  }
})
