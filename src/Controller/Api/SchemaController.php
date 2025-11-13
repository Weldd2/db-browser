<?php

namespace App\Controller\Api;

use App\Service\DatabaseSchemaService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api', name: 'api_schema_')]
class SchemaController extends AbstractController
{
    public function __construct(
        private readonly DatabaseSchemaService $schemaService
    ) {
    }

    #[Route('/schemas', name: 'list', methods: ['GET'])]
    public function listSchemas(Request $request): JsonResponse
    {
        $tabId = $request->query->get('tabId');

        try {
            $schemas = $this->schemaService->listSchemas($tabId);

            return $this->json([
                'success' => true,
                'schemas' => $schemas
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    #[Route('/schemas/{schema}/tables', name: 'tables', methods: ['GET'])]
    public function listTables(string $schema, Request $request): JsonResponse
    {
        $tabId = $request->query->get('tabId');

        try {
            $tables = $this->schemaService->listTables($schema, $tabId);

            return $this->json([
                'success' => true,
                'tables' => $tables
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    #[Route('/tables/{schema}/{table}', name: 'table_structure', methods: ['GET'])]
    public function getTableStructure(string $schema, string $table, Request $request): JsonResponse
    {
        $tabId = $request->query->get('tabId');

        try {
            $structure = $this->schemaService->getTableStructure($schema, $table, $tabId);

            return $this->json([
                'success' => true,
                'structure' => $structure
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
