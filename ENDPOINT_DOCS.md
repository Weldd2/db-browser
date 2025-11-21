# Endpoint Documentation: Row Updates

## POST `/api/rows/update`

This endpoint saves changes to multiple cells in a database table.

### Request Body

```json
{
  "schema": "public",
  "table": "users",
  "updates": [
    {
      "rowIndex": 0,
      "column": "name",
      "newValue": "John Doe"
    },
    {
      "rowIndex": 0,
      "column": "email",
      "newValue": "john@example.com"
    },
    {
      "rowIndex": 2,
      "column": "age",
      "newValue": 30
    }
  ],
  "rows": [
    {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "age": 30
    },
    {
      "id": 2,
      "name": "Jane Smith",
      "email": "jane@example.com",
      "age": 28
    },
    {
      "id": 3,
      "name": "Bob Johnson",
      "email": "bob@example.com",
      "age": 25
    }
  ],
  "columns": ["id", "name", "email", "age"],
  "primary_key_column": "id",
  "tabId": "tab-123"
}
```

### Request Fields

- **schema** (string, required): PostgreSQL schema name (e.g., "public")
- **table** (string, required): Table name to update
- **updates** (array, required): Array of cell modifications with:
  - `rowIndex` (number): Index of the row in the rows array
  - `column` (string): Column name to update
  - `newValue` (any): New value (null for NULL)
- **rows** (array, required): The full data array from the query result
- **columns** (array, required): Array of column names
- **primary_key_column** (string, optional): Primary key column name. If omitted, the endpoint will auto-detect it
- **tabId** (string, optional): Tab ID for multi-tab support

### Success Response (200 OK)

```json
{
  "success": true,
  "message": "Successfully updated 2 row(s)",
  "affected_rows": 2,
  "execution_time": 12.34
}
```

### Error Response (400 Bad Request)

```json
{
  "success": false,
  "message": "Cannot identify primary key column. Please update a table with a primary key.",
  "error": {
    "type": "RuntimeException",
    "message": "Cannot identify primary key column. Please update a table with a primary key."
  }
}
```

## Implementation Details

### Backend (PHP/Symfony)

The endpoint is implemented in:
- **Controller**: `src/Controller/Api/QueryController::updateRows()`
- **Service**: `src/Service/DatabaseRowService::saveRowChanges()`

Key features:
1. **Primary Key Auto-Detection**: If not provided, queries PostgreSQL metadata to find the primary key
2. **Prepared Statements**: Uses parameterized queries to prevent SQL injection
3. **Type Handling**: Correctly handles NULL, boolean, integer, and string values
4. **Transaction Safety**: Each row update is a separate statement (can be wrapped in transaction if needed)
5. **Error Handling**: Provides detailed error messages for debugging

### Frontend (Vue.js)

The endpoint is called from:
- **Store**: `src/stores/results.ts::saveChanges()`
- **Component**: `src/components/results/QueryResults.vue::saveChanges()`
- **API Service**: `src/services/api.ts::saveRowChanges()`

## Testing

### cURL Example

```bash
curl -X POST http://localhost:8000/api/rows/update \
  -H "Content-Type: application/json" \
  -d '{
    "schema": "public",
    "table": "users",
    "updates": [
      {
        "rowIndex": 0,
        "column": "name",
        "newValue": "Updated Name"
      }
    ],
    "rows": [{"id": 1, "name": "Old Name"}],
    "columns": ["id", "name"],
    "primary_key_column": "id"
  }'
```

### PostgreSQL Equivalence

The endpoint executes UPDATE statements like:

```sql
UPDATE public.users
SET name = $1
WHERE id = $2;
```

Where `$1` is the new value and `$2` is the primary key value from the original row.

## Security Considerations

1. ✅ **SQL Injection Protection**: Uses prepared statements with parameterized queries
2. ✅ **Type Safety**: Values are properly typed based on their origin
3. ✅ **Identifier Quoting**: Table and column names are properly quoted
4. ✅ **Primary Key Validation**: Only updates rows that have a primary key value
5. ⚠️  **No Authorization**: Ensure API-level authentication/authorization is in place
6. ⚠️  **No Row-Level Security**: All updates are executed as the connected user

## Limitations

1. Only works with tables that have a primary key
2. Cannot update multiple tables at once
3. No transaction wrapping (each row update is separate)
4. No cascading delete/update constraints validation
5. Cannot update composite primary keys (only single column PKs)
