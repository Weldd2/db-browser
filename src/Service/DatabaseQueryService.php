<?php

namespace App\Service;

class DatabaseQueryService
{
    private const MAX_ROWS = 1000;

    public function __construct(
        private readonly DatabaseConnectionService $connectionService
    ) {
    }

    public function executeQuery(string $query, ?string $searchPath = null, ?string $tabId = null): array
    {
        $connection = $this->connectionService->getConnection($tabId);
        $startTime = microtime(true);

        try {
            // Définir le search_path si fourni
            if ($searchPath !== null) {
                $connection->executeStatement(
                    'SET search_path TO ' . $connection->quote($searchPath) . ', public'
                );
            }

            $queryType = $this->getQueryType($query);

            if ($queryType === 'SELECT') {
                $limitedQuery = $this->addLimitIfNeeded($query);
                $result = $connection->executeQuery($limitedQuery);
                $rows = $result->fetchAllAssociative();

                // Convertir les streams en valeurs utilisables
                $rows = $this->processStreamResources($rows);

                $rowCount = count($rows);
                $executionTime = round((microtime(true) - $startTime) * 1000, 2);

                return [
                    'type' => 'select',
                    'rows' => $rows,
                    'row_count' => $rowCount,
                    'execution_time' => $executionTime,
                    'columns' => $this->getColumnNames($rows)
                ];
            } else {
                $affectedRows = $connection->executeStatement($query);
                $executionTime = round((microtime(true) - $startTime) * 1000, 2);

                return [
                    'type' => strtolower($queryType),
                    'affected_rows' => $affectedRows,
                    'execution_time' => $executionTime,
                    'message' => "Query executed successfully. {$affectedRows} row(s) affected."
                ];
            }
        } catch (\Exception $e) {
            throw new \RuntimeException('Query execution failed: ' . $e->getMessage());
        }
    }

    private function processStreamResources(array $rows): array
    {
        return array_map(function ($row) {
            return array_map(function ($value) {
                // Si c'est une ressource stream
                if (is_resource($value)) {
                    // Lire le contenu du stream
                    $content = stream_get_contents($value);
                    fclose($value);

                    // Vérifier si c'est du binaire ou du texte
                    if ($this->isBinary($content)) {
                        // Pour les données binaires, retourner en base64
                        return [
                            'type' => 'binary',
                            'data' => base64_encode($content),
                            'size' => strlen($content)
                        ];
                    } else {
                        // Pour le texte, retourner tel quel
                        return $content;
                    }
                }

                return $value;
            }, $row);
        }, $rows);
    }

    private function isBinary(string $content): bool
    {
        // Vérifier si le contenu contient des caractères non-imprimables
        // indiquant des données binaires
        if (empty($content)) {
            return false;
        }

        // Si plus de 30% de caractères non-imprimables, considérer comme binaire
        $nonPrintable = 0;
        $length = min(strlen($content), 8192); // Vérifier max 8KB

        for ($i = 0; $i < $length; $i++) {
            $ord = ord($content[$i]);
            // Caractères de contrôle (sauf tab, newline, carriage return)
            if ($ord < 32 && $ord !== 9 && $ord !== 10 && $ord !== 13) {
                $nonPrintable++;
            }
        }

        return ($nonPrintable / $length) > 0.3;
    }

    private function getQueryType(string $query): string
    {
        $query = trim($query);
        $firstWord = strtoupper(explode(' ', $query)[0]);

        return match ($firstWord) {
            'SELECT', 'WITH' => 'SELECT',
            'INSERT' => 'INSERT',
            'UPDATE' => 'UPDATE',
            'DELETE' => 'DELETE',
            'CREATE' => 'CREATE',
            'ALTER' => 'ALTER',
            'DROP' => 'DROP',
            'TRUNCATE' => 'TRUNCATE',
            default => 'OTHER'
        };
    }

    private function addLimitIfNeeded(string $query): string
    {
        // Vérifier si la requête a déjà un LIMIT
        if (preg_match('/\bLIMIT\s+\d+/i', $query)) {
            return $query;
        }

        // Ajouter LIMIT si pas présent
        return rtrim($query, '; ') . ' LIMIT ' . self::MAX_ROWS;
    }

    private function getColumnNames(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        return array_keys($rows[0]);
    }
}
