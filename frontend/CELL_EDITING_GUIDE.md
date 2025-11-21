# Cell Editing Feature - User Guide

## Overview
The Cell component allows you to view, edit, and save changes to database table data directly from the query results interface.

## Features

### 1. Cell Display (Default Mode)
- **Limited Display**: Shows up to 30 characters per cell, with ellipsis (`…`) if content is longer
- **Hover Effects**: Cells highlight on hover for better visibility
- **Type Formatting**: NULL values shown in italics, booleans displayed as "true"/"false"

### 2. Expand/Collapse
- **Expand Button** (↗): Appears on hover when cell content exceeds 30 characters
- **Full Content**: Shows complete cell value when expanded
- **Collapse Button** (↙): Click to return to truncated view
- **Tooltip**: Content is visible in title attribute on hover

### 3. Copy to Clipboard
- **Single Click**: Click any cell to copy its value to clipboard
- **Feedback**: "Copié" message appears briefly to confirm
- **NULL Handling**: "NULL" text is copied for null values
- **Duration**: Feedback disappears after 1.5 seconds

### 4. Edit Mode
- **Double-Click**: Double-click a cell to enter edit mode
- **Input Type**:
  - Single-line input for short content
  - Textarea for content > 50 characters or with newlines
- **Keyboard Shortcuts**:
  - `Enter` or `Ctrl+Enter` / `Cmd+Enter`: Save changes
  - `Escape`: Cancel editing
- **Action Buttons**:
  - ✓ Green button: Save
  - ✕ Red button: Cancel
- **NULL Support**: Empty text input saves as NULL value

### 5. Live Display Updates
- **Immediate Feedback**: Changes appear in the table immediately after saving
- **No Page Reload**: Edit and see results instantly
- **Data Sync**: Frontend data stays synchronized with modifications

### 6. Save to Database
- **Visible Button**: "💾 Enregistrer" button appears only when modifications exist
- **Count Display**: Shows number of pending changes: `Enregistrer (3)`
- **Loading State**: Button shows "Enregistrement..." while saving
- **Auto-Detection**: Automatically detects schema and table from query
- **Error Handling**: Shows detailed error messages if save fails

## Workflow Example

```
1. Execute query: SELECT * FROM users
   ↓
2. View results in table
   ↓
3. Hover over a cell to see full content or copy
   ↓
4. Double-click to edit cell value
   ↓
5. Edit text and press Enter (or click ✓)
   ↓
6. See updated value in table (live update)
   ↓
7. Repeat for multiple cells
   ↓
8. Click "💾 Enregistrer (N)" button
   ↓
9. Changes are saved to database
   ↓
10. Button disappears (no more pending changes)
```

## Limitations

1. **Table Requirements**: Table must have a primary key for updates to work
2. **Single Queries**: Only works with single SELECT queries (not multiple queries separated by `;`)
3. **Schema Detection**: Uses regex to extract schema/table from query
   - Best results with: `SELECT * FROM schema.table` or `SELECT * FROM table`
   - May fail with complex joins or subqueries
4. **No Row Addition**: Cannot add new rows through this interface
5. **No Row Deletion**: Cannot delete rows through this interface

## Keyboard Shortcuts

| Action | Shortcut |
|--------|----------|
| Copy to Clipboard | Single Click |
| Expand/Collapse | Click ↗/↙ button on hover |
| Enter Edit Mode | Double-click |
| Save Edit | Enter or Ctrl+Enter (Cmd+Enter on Mac) |
| Cancel Edit | Escape |

## Error Messages

### "Cannot identify primary key column"
- **Cause**: Table doesn't have a primary key or it couldn't be detected
- **Solution**: The table must have a defined primary key to support updates

### "Impossible de déterminer la table"
- **Cause**: Schema/table couldn't be extracted from the query
- **Solution**: Ensure your query includes `FROM schema.table` or `FROM table`

### Network/Connection Errors
- **Cause**: Backend API is unreachable or there's a network issue
- **Solution**: Check that the backend server is running and accessible

## Data Types

The component handles the following data types:
- **NULL**: Shown as "NULL" in italics, empty input saves as NULL
- **Boolean**: Displayed as "true"/"false", can be edited
- **Integer**: Numeric values
- **String**: Text values including special characters
- **Timestamp**: ISO format strings
- **JSON**: Stored as text

## Performance Notes

- **No pagination limit on edit**: All results are available for editing
- **Efficient Updates**: Only modified cells are sent to the backend
- **Grouped Updates**: Multiple changes to the same row are combined into one UPDATE

## Browser Compatibility

- **Clipboard API**: Requires modern browser (Chrome, Firefox, Safari, Edge)
- **TextArea Support**: All modern browsers
- **Keyboard Events**: Full support in all browsers

## Troubleshooting

### Changes don't appear in database
1. Check if the "💾 Enregistrer" button is visible
2. Click the button and check for error messages
3. Verify the table has a primary key
4. Check database user permissions (UPDATE privilege)
5. Open browser console (F12) for detailed error logs

### Copy not working
1. Check browser's clipboard permissions
2. Try refreshing the page
3. Ensure HTTPS if accessing remotely (clipboard access restricted on HTTP)

### Edit mode won't open
1. Check if the cell is within a SELECT result (not error/success messages)
2. Try refreshing the query
3. Check browser console for JavaScript errors

## Security

- **Input Validation**: Backend validates all inputs before executing updates
- **Prepared Statements**: SQL queries use parameterized statements (no injection)
- **Type Safety**: Values are properly typed for database
- **User Permissions**: Updates respect PostgreSQL user permissions

⚠️  **Note**: Ensure you have proper authentication/authorization configured on the backend before using in production.
