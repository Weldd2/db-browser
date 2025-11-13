<?php

namespace App\Service;

use Doctrine\DBAL\Schema\Column;

class DatabaseSchemaService
{
    public function __construct(
        private readonly DatabaseConnectionService $connectionService
    ) {
    }

    public function listSchemas(?string $tabId = null): array
    {
        $connection = $this->connectionService->getConnection($tabId);

        $sql = "
            SELECT schema_name
            FROM information_schema.schemata
            WHERE schema_name NOT IN ('pg_catalog', 'information_schema', 'pg_toast')
            ORDER BY schema_name
        ";

        $result = $connection->executeQuery($sql);
        $schemas = [];

        while ($row = $result->fetchAssociative()) {
            $schemas[] = $row['schema_name'];
        }

        return $schemas;
    }

    public function listTables(string $schema, ?string $tabId = null): array
    {
        $connection = $this->connectionService->getConnection($tabId);

        $sql = "
            SELECT
                table_name,
                (
                    SELECT COUNT(*)
                    FROM information_schema.columns
                    WHERE table_schema = :schema
                    AND table_name = t.table_name
                ) as column_count
            FROM information_schema.tables t
            WHERE table_schema = :schema
            AND table_type = 'BASE TABLE'
            ORDER BY table_name
        ";

        $result = $connection->executeQuery($sql, ['schema' => $schema]);
        $tables = [];

        while ($row = $result->fetchAssociative()) {
            $tables[] = [
                'name' => $row['table_name'],
                'column_count' => (int) $row['column_count']
            ];
        }

        return $tables;
    }

    public function getTableStructure(string $schema, string $table, ?string $tabId = null): array
    {
        $connection = $this->connectionService->getConnection($tabId);

        // Récupérer les colonnes
        $columnsSql = "
            SELECT
                column_name,
                data_type,
                character_maximum_length,
                is_nullable,
                column_default
            FROM information_schema.columns
            WHERE table_schema = :schema
            AND table_name = :table
            ORDER BY ordinal_position
        ";

        $columnsResult = $connection->executeQuery(
            $columnsSql,
            ['schema' => $schema, 'table' => $table]
        );
        $columns = [];

        while ($row = $columnsResult->fetchAssociative()) {
            $columns[] = [
                'name' => $row['column_name'],
                'type' => $row['data_type'],
                'length' => $row['character_maximum_length'],
                'nullable' => $row['is_nullable'] === 'YES',
                'default' => $row['column_default']
            ];
        }

        // Récupérer les contraintes (primary key, foreign keys, unique, etc.)
        $constraintsSql = "
            SELECT
                tc.constraint_name,
                tc.constraint_type,
                kcu.column_name,
                ccu.table_schema AS foreign_table_schema,
                ccu.table_name AS foreign_table_name,
                ccu.column_name AS foreign_column_name
            FROM information_schema.table_constraints tc
            LEFT JOIN information_schema.key_column_usage kcu
                ON tc.constraint_name = kcu.constraint_name
                AND tc.table_schema = kcu.table_schema
            LEFT JOIN information_schema.constraint_column_usage ccu
                ON ccu.constraint_name = tc.constraint_name
                AND ccu.table_schema = tc.table_schema
            WHERE tc.table_schema = :schema
            AND tc.table_name = :table
            ORDER BY tc.constraint_type, kcu.ordinal_position
        ";

        $constraintsResult = $connection->executeQuery(
            $constraintsSql,
            ['schema' => $schema, 'table' => $table]
        );
        $constraints = [];

        while ($row = $constraintsResult->fetchAssociative()) {
            $constraints[] = [
                'name' => $row['constraint_name'],
                'type' => $row['constraint_type'],
                'column' => $row['column_name'],
                'foreign_table_schema' => $row['foreign_table_schema'],
                'foreign_table' => $row['foreign_table_name'],
                'foreign_column' => $row['foreign_column_name']
            ];
        }

        // Récupérer les indexes
        $indexesSql = "
            SELECT
                i.relname as index_name,
                a.attname as column_name,
                ix.indisunique as is_unique,
                ix.indisprimary as is_primary
            FROM pg_class t
            JOIN pg_index ix ON t.oid = ix.indrelid
            JOIN pg_class i ON i.oid = ix.indexrelid
            JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY(ix.indkey)
            JOIN pg_namespace n ON n.oid = t.relnamespace
            WHERE n.nspname = :schema
            AND t.relname = :table
            AND t.relkind = 'r'
            ORDER BY i.relname
        ";

        $indexesResult = $connection->executeQuery(
            $indexesSql,
            ['schema' => $schema, 'table' => $table]
        );
        $indexes = [];

        while ($row = $indexesResult->fetchAssociative()) {
            $indexes[] = [
                'name' => $row['index_name'],
                'column' => $row['column_name'],
                'unique' => (bool) $row['is_unique'],
                'primary' => (bool) $row['is_primary']
            ];
        }

        return [
            'schema' => $schema,
            'table' => $table,
            'columns' => $columns,
            'constraints' => $constraints,
            'indexes' => $indexes
        ];
    }
}
