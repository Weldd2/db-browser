<?php

namespace App\Controller\Api;

use App\Service\DatabaseQueryService;
use App\Service\DatabaseRowService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api', name: 'api_query_')]
class QueryController extends AbstractController
{
    public function __construct(
        private readonly DatabaseQueryService $queryService,
        private readonly DatabaseRowService $rowService
    ) {
    }

    #[Route('/query', name: 'execute', methods: ['POST'])]
    public function execute(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['query']) || empty($data['query'])) {
            return $this->json([
                'success' => false,
                'message' => 'Query is required'
            ], 400);
        }

        $query = trim($data['query']);
        $searchPath = $data['search_path'] ?? null;
        $tabId = $data['tabId'] ?? null;

        // Supporter les requêtes multiples
        $statements = $this->splitStatements($query);

        if (empty($statements)) {
            return $this->json([
                'success' => false,
                'message' => 'No valid statements found'
            ], 400);
        }

        // Si une seule requête, retourner le format classique
        if (count($statements) === 1) {
            try {
                $result = $this->queryService->executeQuery($statements[0], $searchPath, $tabId);
                return $this->json([
                    'success' => true,
                    'result' => $result
                ]);
            } catch (\Exception $e) {
                return $this->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'error' => [
                        'type' => get_class($e),
                        'message' => $e->getMessage()
                    ]
                ], 400);
            }
        }

        // Exécuter plusieurs requêtes
        $results = [];
        $totalTime = 0;

        foreach ($statements as $index => $statement) {
            try {
                $result = $this->queryService->executeQuery($statement, $searchPath, $tabId);
                $totalTime += $result['execution_time'];
                $results[] = [
                    'success' => true,
                    'query' => $statement,
                    'result' => $result
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'success' => false,
                    'query' => $statement,
                    'error' => $e->getMessage()
                ];
                // On continue l'exécution des autres requêtes
            }
        }

        return $this->json([
            'success' => true,
            'multiple' => true,
            'total_execution_time' => $totalTime,
            'results' => $results
        ]);
    }

    #[Route('/rows/update', name: 'update_rows', methods: ['POST'])]
    public function updateRows(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validate required fields
        $required = ['schema', 'table', 'updates', 'rows', 'columns'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                return $this->json([
                    'success' => false,
                    'message' => "Missing required field: {$field}"
                ], 400);
            }
        }

        $tabId = $data['tabId'] ?? null;

        try {
            $result = $this->rowService->saveRowChanges($data, $tabId);
            return $this->json([
                'success' => true,
                'message' => $result['message'],
                'affected_rows' => $result['affected_rows'],
                'execution_time' => $result['execution_time']
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => [
                    'type' => get_class($e),
                    'message' => $e->getMessage()
                ]
            ], 400);
        }
    }

    private function splitStatements(string $query): array
    {
        $statements = [];
        $currentStatement = '';
        $inString = false;
        $stringChar = null;
        $escaped = false;

        for ($i = 0; $i < strlen($query); $i++) {
            $char = $query[$i];

            if ($escaped) {
                $currentStatement .= $char;
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $currentStatement .= $char;
                $escaped = true;
                continue;
            }

            if (($char === '"' || $char === "'") && !$inString) {
                $inString = true;
                $stringChar = $char;
                $currentStatement .= $char;
                continue;
            }

            if ($char === $stringChar && $inString) {
                $inString = false;
                $stringChar = null;
                $currentStatement .= $char;
                continue;
            }

            if ($char === ';' && !$inString) {
                $trimmedStatement = trim($currentStatement);
                if (!empty($trimmedStatement)) {
                    $statements[] = $trimmedStatement;
                }
                $currentStatement = '';
                continue;
            }

            $currentStatement .= $char;
        }

        // Ajouter la dernière requête si elle existe
        $trimmedStatement = trim($currentStatement);
        if (!empty($trimmedStatement)) {
            $statements[] = $trimmedStatement;
        }

        return $statements;
    }
}
