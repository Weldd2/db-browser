# Quick Test Guide - Cell Editing Feature

## Prerequisites

1. Backend running: `php -S localhost:8000 -t public/` (or Docker)
2. Frontend running: `npm run dev` in `frontend/` directory
3. PostgreSQL database with test table

## Setup Test Data

### Create Test Table

```sql
-- Connect to your database
psql -h localhost -U postgres -d your_database

-- Create test table
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100),
    age INT
);

-- Insert test data
INSERT INTO users (name, email, age) VALUES
    ('Alice Johnson', 'alice@example.com', 28),
    ('Bob Smith', 'bob@example.com', 35),
    ('Charlie Brown', 'charlie@example.com', 42);

SELECT * FROM users;
```

## Test Steps

### 1. Test Display Truncation
```
1. Open frontend (http://localhost:3000 or similar)
2. Connect to your database
3. Execute: SELECT * FROM users;
4. Observe cell display (should truncate at 30 chars)
```

### 2. Test Expand/Collapse
```
1. Hover over a cell with content longer than 30 chars
2. Click the ↗ button that appears
3. Content should expand to show full value
4. Click ↙ button to collapse
```

### 3. Test Copy to Clipboard
```
1. Click any cell once
2. Should see "Copié" message appear briefly
3. Paste (Ctrl+V / Cmd+V) to verify content was copied
```

### 4. Test Edit Mode
```
1. Double-click a cell to enter edit mode
2. Should see green ✓ and red ✕ buttons
3. Change the value
4. Press Enter to save
5. See value update immediately in table
```

### 5. Test Edit Validation
```
1. Double-click a cell
2. Press Escape
3. Value should revert (edit cancelled)
```

### 6. Test NULL Values
```
1. Double-click a cell
2. Delete all content (make it empty)
3. Press Enter
4. Cell should display "NULL" in italics
```

### 7. Test Save to Database
```
1. Make several cell edits:
   - Change a name
   - Change an email
   - Clear a field (set to NULL)
2. Button "💾 Enregistrer (3)" should appear
3. Click the button
4. Should see success message with count
5. Execute: SELECT * FROM users; in new query
6. Verify changes are persisted in database
```

### 8. Test Error Handling
```
1. Open browser console (F12)
2. Make a cell edit
3. Try to save with incorrect schema name (edit code temporarily)
4. Should see error message with details
5. Button should become enabled again
```

## Expected Behavior Summary

| Action | Expected Result |
|--------|-----------------|
| Open query results | Cells display truncated at 30 chars |
| Hover cell | Highlight background, expand button appears |
| Click expand button | Full content visible |
| Click cell once | "Copié" message, value in clipboard |
| Double-click cell | Edit mode with input field |
| Edit & press Enter | Value saves, live update, button appears |
| Edit & press Escape | Edit cancelled, value reverts |
| Empty field & save | Cell shows "NULL" in italics |
| Click save button | Success message, changes in database |
| Clear fields | Button shows count of modifications |

## API Testing (cURL)

### Test Backend Endpoint Directly

```bash
# Test successful update
curl -X POST http://localhost:8000/api/rows/update \
  -H "Content-Type: application/json" \
  -d '{
    "schema": "public",
    "table": "users",
    "updates": [
      {
        "rowIndex": 0,
        "column": "name",
        "newValue": "Alice Updated"
      }
    ],
    "rows": [
      {"id": 1, "name": "Alice Johnson", "email": "alice@example.com", "age": 28},
      {"id": 2, "name": "Bob Smith", "email": "bob@example.com", "age": 35},
      {"id": 3, "name": "Charlie Brown", "email": "charlie@example.com", "age": 42}
    ],
    "columns": ["id", "name", "email", "age"],
    "primary_key_column": "id"
  }'

# Expected response
{
  "success": true,
  "message": "Successfully updated 1 row(s)",
  "affected_rows": 1,
  "execution_time": 23.45
}
```

### Test Error Cases

```bash
# Missing required field
curl -X POST http://localhost:8000/api/rows/update \
  -H "Content-Type: application/json" \
  -d '{"schema": "public"}'
# Expected: 400 error "Missing required field: table"

# Invalid table
curl -X POST http://localhost:8000/api/rows/update \
  -H "Content-Type: application/json" \
  -d '{
    "schema": "public",
    "table": "nonexistent_table",
    "updates": [],
    "rows": [],
    "columns": []
  }'
# Expected: Error about primary key detection
```

## Browser Console Debugging

```javascript
// Check store state
console.log($pinia.state.value.results.modifications)

// Check query result
console.log($pinia.state.value.query.queryResult)

// Manually trigger save (for testing)
await $pinia.state.value.results.saveChanges('public', 'users', rows, columns)
```

## Performance Testing

### Load Test
```sql
-- Create larger test table
CREATE TABLE test_data AS
SELECT
    generate_series(1, 1000) AS id,
    'User ' || generate_series(1, 1000) AS name,
    'user' || generate_series(1, 1000) || '@example.com' AS email,
    (random() * 80 + 18)::int AS age;

ALTER TABLE test_data ADD PRIMARY KEY (id);
```

Then:
1. Execute: `SELECT * FROM test_data LIMIT 1000;`
2. Make edits to multiple cells
3. Save and monitor execution time in response
4. Check backend logs for query execution time

## Cleanup

```bash
# Reset test data after testing
psql -h localhost -U postgres -d your_database -c "
DELETE FROM users;
INSERT INTO users (name, email, age) VALUES
    ('Alice Johnson', 'alice@example.com', 28),
    ('Bob Smith', 'bob@example.com', 35),
    ('Charlie Brown', 'charlie@example.com', 42);
"
```

## Common Issues & Solutions

### Issue: Button doesn't appear after edit
- **Solution**: Check console for errors, ensure Cell component emits properly

### Issue: Changes not saved to database
- **Solution**:
  1. Check browser console for network errors
  2. Verify backend logs for SQL errors
  3. Ensure database user has UPDATE privilege
  4. Confirm table has primary key

### Issue: Clipboard doesn't work
- **Solution**:
  1. Check HTTPS (clipboard restricted on HTTP)
  2. Browser must allow clipboard access
  3. Check browser permissions

### Issue: Schema/Table not detected
- **Solution**:
  1. Use format: `SELECT * FROM schema.table` or `SELECT * FROM table`
  2. Avoid complex queries with JOINs
  3. Check query in debugger to see parsed schema/table

## Next Steps

Once testing is successful:
1. Run full test suite: `npm test` (frontend) & `php bin/console test` (backend)
2. Test with different PostgreSQL versions if possible
3. Test with various data types (timestamps, JSON, etc.)
4. Test with different table structures
5. Load test with larger datasets
6. Security audit before production
