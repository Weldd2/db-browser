# Backend Changes - Row Update Feature

## Overview
Implemented a new API endpoint to persist cell modifications from the frontend to PostgreSQL database.

## Files Created

### 1. `src/Service/DatabaseRowService.php`
New service class responsible for handling row updates.

**Key Methods:**
- `saveRowChanges(array $data, ?string $tabId): array`
  - Main entry point for updating multiple cells
  - Groups updates by row for efficient SQL generation
  - Auto-detects primary key if not provided
  - Handles NULL values, booleans, integers, and strings
  - Returns execution result with affected rows count

**Features:**
- **Primary Key Detection**: Queries PostgreSQL metadata (`pg_index`, `pg_attribute`, `pg_class`, `pg_namespace`)
- **Type-Safe Parameters**: Uses proper PDO parameter types
- **SQL Injection Prevention**: Uses Doctrine DBAL's quoting methods
- **Error Handling**: Detailed error messages for debugging

**Implementation Details:**
- Groups updates by row index to combine multiple column changes
- Builds parameterized UPDATE statements: `UPDATE schema.table SET col1=?, col2=? WHERE pk=?`
- Executes one statement per modified row
- Returns total affected rows across all statements

## Files Modified

### 1. `src/Controller/Api/QueryController.php`
Added new route handler for cell updates.

**Changes:**
- Injected `DatabaseRowService` in constructor
- Added new method `updateRows(Request $request): JsonResponse`
- New route: `POST /api/rows/update`

**Validation:**
- Checks for required fields: schema, table, updates, rows, columns
- Returns 400 Bad Request with descriptive error if validation fails

**Response Format:**
```json
{
  "success": true,
  "message": "Successfully updated 2 row(s)",
  "affected_rows": 2,
  "execution_time": 12.34
}
```

## API Endpoint

### Route
```
POST /api/rows/update
```

### Parameters
See `ENDPOINT_DOCS.md` for full documentation including:
- Request body structure
- Response format
- Error handling
- Security considerations

## Testing

A test file was created at `tests/Service/DatabaseRowServiceTest.php` with basic unit tests.

To run tests:
```bash
php bin/console test
```

## Security Considerations

✅ **Implemented:**
- Parameterized queries (SQL injection protection)
- Proper identifier quoting
- Type-safe parameter binding
- Primary key validation

⚠️  **To be implemented:**
- API authentication/authorization
- Row-level access control
- Transaction wrapping for consistency
- Audit logging

## Database Requirements

1. **Primary Key**: Tables must have a primary key (auto-detected or specified)
2. **Permissions**: Connected user must have UPDATE privilege on target table
3. **PostgreSQL Version**: Tested with PostgreSQL 12+

## Limitations

1. Only works with tables having a primary key
2. Cannot update multiple tables in one request
3. No transaction wrapping (each row is separate UPDATE)
4. Cannot handle composite primary keys (single column only)
5. No cascading constraint validation

## Future Improvements

1. Wrap updates in a transaction for atomicity
2. Support composite primary keys
3. Add row-level security checks
4. Implement audit logging
5. Add transaction rollback on error
6. Support for multiple table updates
7. Batch update optimization
