<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;

class DatabaseRowService
{
    public function __construct(
        private readonly DatabaseConnectionService $connectionService
    ) {
    }

    /**
     * Save changes to multiple rows in a table
     *
     * @param array{
     *     schema: string,
     *     table: string,
     *     updates: array<array{rowIndex: int, column: string, newValue: mixed}>,
     *     rows: array<array>,
     *     columns: array<string>,
     *     primary_key_column?: string,
     *     original_primary_key_values?: array<int, mixed>
     * } $data
     */
    public function saveRowChanges(array $data, ?string $tabId = null): array
    {
        $connection = $this->connectionService->getConnection($tabId);
        $startTime = microtime(true);

        $schema = $data['schema'];
        $table = $data['table'];
        $updates = $data['updates'];
        $rows = $data['rows'];
        $columns = $data['columns'];
        $primaryKeyColumn = $data['primary_key_column'] ?? $this->findPrimaryKeyColumn($connection, $schema, $table);
        $originalPrimaryKeyValues = $data['original_primary_key_values'] ?? [];

        if (!$primaryKeyColumn) {
            throw new \RuntimeException('Cannot identify primary key column. Please update a table with a primary key.');
        }

        if (empty($updates)) {
            return [
                'success' => true,
                'affected_rows' => 0,
                'execution_time' => 0,
                'message' => 'No updates to process'
            ];
        }

        try {
            $affectedRows = 0;

            // Group updates by row to handle multiple column changes in one row
            $updatesByRow = [];
            foreach ($updates as $update) {
                $rowIndex = $update['rowIndex'];
                if (!isset($updatesByRow[$rowIndex])) {
                    $updatesByRow[$rowIndex] = [];
                }
                $updatesByRow[$rowIndex][$update['column']] = $update['newValue'];
            }

            // Execute UPDATE for each modified row
            foreach ($updatesByRow as $rowIndex => $columnUpdates) {
                if (!isset($rows[$rowIndex])) {
                    continue;
                }

                $row = $rows[$rowIndex];
                // Use original primary key value if provided, otherwise use current row value
                $primaryKeyValue = $originalPrimaryKeyValues[$rowIndex] ?? ($row[$primaryKeyColumn] ?? null);

                if ($primaryKeyValue === null) {
                    continue;
                }

                // Build the UPDATE query
                $setClause = [];
                $params = [];
                $types = [];

                foreach ($columnUpdates as $column => $newValue) {
                    $setClause[] = sprintf('%s = ?', $this->quoteIdentifier($connection, $column));
                    $params[] = $newValue;
                    $types[] = $this->getParameterType($newValue);
                }

                $params[] = $primaryKeyValue;
                $types[] = $this->getParameterType($primaryKeyValue);

                $query = sprintf(
                    'UPDATE %s SET %s WHERE %s = ?',
                    $this->getFullTableName($connection, $schema, $table),
                    implode(', ', $setClause),
                    $this->quoteIdentifier($connection, $primaryKeyColumn)
                );

                $affectedRows += $connection->executeStatement($query, $params, $types);
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);

            return [
                'success' => true,
                'affected_rows' => $affectedRows,
                'execution_time' => $executionTime,
                'message' => "Successfully updated {$affectedRows} row(s)"
            ];
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to save row changes: ' . $e->getMessage());
        }
    }

    /**
     * Find the primary key column for a table
     */
    private function findPrimaryKeyColumn(Connection $connection, string $schema, string $table): ?string
    {
        try {
            $query = <<<SQL
                SELECT a.attname
                FROM pg_index i
                JOIN pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey)
                JOIN pg_class t ON t.oid = i.indrelid
                JOIN pg_namespace n ON n.oid = t.relnamespace
                WHERE i.indisprimary AND n.nspname = ? AND t.relname = ?
                LIMIT 1
            SQL;

            $result = $connection->executeQuery($query, [$schema, $table]);
            $row = $result->fetchAssociative();

            return $row['attname'] ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Quote an identifier (column name, table name, etc.)
     */
    private function quoteIdentifier(Connection $connection, string $identifier): string
    {
        return $connection->quoteIdentifier($identifier);
    }

    /**
     * Get full table name with schema
     */
    private function getFullTableName(Connection $connection, string $schema, string $table): string
    {
        return $connection->quoteIdentifier($schema) . '.' . $connection->quoteIdentifier($table);
    }

    /**
     * Determine the parameter type for a value
     */
    private function getParameterType($value): ?string
    {
        if ($value === null) {
            return Types::NULL;
        }

        if (is_bool($value)) {
            return Types::BOOLEAN;
        }

        if (is_int($value)) {
            return Types::INTEGER;
        }

        return Types::STRING;
    }
}
