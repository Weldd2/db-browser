<?php

namespace App\Controller\Api;

use App\Service\DatabaseConnectionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/connection', name: 'api_connection_')]
class ConnectionController extends AbstractController
{
    public function __construct(
        private readonly DatabaseConnectionService $connectionService
    ) {
    }

    #[Route('/test', name: 'test', methods: ['POST'])]
    public function test(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!$this->validateConnectionData($data)) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid connection data'
            ], 400);
        }

        try {
            $result = $this->connectionService->testConnection(
                $data['host'],
                $data['port'],
                $data['database'],
                $data['username'],
                $data['password']
            );

            return $this->json([
                'success' => true,
                'message' => 'Connection successful'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    #[Route('/connect', name: 'connect', methods: ['POST'])]
    public function connect(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!$this->validateConnectionData($data)) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid connection data'
            ], 400);
        }

        try {
            $this->connectionService->setConnection(
                $data['host'],
                $data['port'],
                $data['database'],
                $data['username'],
                $data['password']
            );

            return $this->json([
                'success' => true,
                'message' => 'Connected successfully'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    #[Route('/disconnect', name: 'disconnect', methods: ['POST'])]
    public function disconnect(): JsonResponse
    {
        $this->connectionService->disconnect();

        return $this->json([
            'success' => true,
            'message' => 'Disconnected successfully'
        ]);
    }

    private function validateConnectionData(?array $data): bool
    {
        if (!$data) {
            return false;
        }

        return isset(
            $data['host'],
            $data['port'],
            $data['database'],
            $data['username'],
            $data['password']
        );
    }
}
