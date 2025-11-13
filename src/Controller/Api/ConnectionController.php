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

    /**
     * Test a connection (host/port/user/password) without persisting
     */
    #[Route('/test', name: 'test', methods: ['POST'])]
    public function test(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['host'], $data['port'], $data['username'], $data['password'])) {
            return $this->json([
                'success' => false,
                'message' => 'Missing required fields: host, port, username, password'
            ], 400);
        }

        try {
            $this->connectionService->testConnection(
                $data['host'],
                $data['port'],
                $data['username'],
                $data['password'],
                $data['database'] ?? null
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

    /**
     * Save a connection configuration
     */
    #[Route('/save', name: 'save', methods: ['POST'])]
    public function saveConnection(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['name'], $data['host'], $data['port'])) {
            return $this->json([
                'success' => false,
                'message' => 'Missing required fields: name, host, port'
            ], 400);
        }

        try {
            $this->connectionService->saveConnection(
                $data['name'],
                $data['host'],
                $data['port']
            );

            return $this->json([
                'success' => true,
                'message' => 'Connection saved successfully'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get all saved connections
     */
    #[Route('/list', name: 'list', methods: ['GET'])]
    public function listConnections(): JsonResponse
    {
        $connections = $this->connectionService->getConnections();

        return $this->json([
            'success' => true,
            'connections' => $connections
        ]);
    }

    /**
     * Save a user for a connection
     */
    #[Route('/user/save', name: 'user_save', methods: ['POST'])]
    public function saveUser(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['connectionName'], $data['username'], $data['password'])) {
            return $this->json([
                'success' => false,
                'message' => 'Missing required fields: connectionName, username, password'
            ], 400);
        }

        try {
            $this->connectionService->saveUser(
                $data['connectionName'],
                $data['username'],
                $data['password']
            );

            return $this->json([
                'success' => true,
                'message' => 'User saved successfully'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get users for a connection
     */
    #[Route('/user/list/{connectionName}', name: 'user_list', methods: ['GET'])]
    public function listUsers(string $connectionName): JsonResponse
    {
        try {
            $users = $this->connectionService->getUsersForConnection($connectionName);

            return $this->json([
                'success' => true,
                'users' => $users
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * List databases for a connection/user
     */
    #[Route('/databases', name: 'databases', methods: ['POST'])]
    public function listDatabases(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['connectionName'], $data['username'])) {
            return $this->json([
                'success' => false,
                'message' => 'Missing required fields: connectionName, username'
            ], 400);
        }

        try {
            $databases = $this->connectionService->listDatabases(
                $data['connectionName'],
                $data['username']
            );

            return $this->json([
                'success' => true,
                'databases' => $databases
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Set active connection (connection + user + database) for a specific tab
     */
    #[Route('/activate', name: 'activate', methods: ['POST'])]
    public function activate(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['connectionName'], $data['username'], $data['database'])) {
            return $this->json([
                'success' => false,
                'message' => 'Missing required fields: connectionName, username, database'
            ], 400);
        }

        try {
            $this->connectionService->setActiveConnection(
                $data['connectionName'],
                $data['username'],
                $data['database'],
                $data['tabId'] ?? null
            );

            return $this->json([
                'success' => true,
                'message' => 'Connection activated successfully'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Switch database for a specific tab
     */
    #[Route('/database/switch', name: 'database_switch', methods: ['POST'])]
    public function switchDatabase(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['database'])) {
            return $this->json([
                'success' => false,
                'message' => 'Missing required field: database'
            ], 400);
        }

        try {
            $this->connectionService->switchDatabase(
                $data['database'],
                $data['tabId'] ?? null
            );

            return $this->json([
                'success' => true,
                'message' => 'Database switched successfully'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get active connection info for a specific tab
     */
    #[Route('/active', name: 'active', methods: ['GET'])]
    public function getActive(Request $request): JsonResponse
    {
        $tabId = $request->query->get('tabId');
        $activeConnection = $this->connectionService->getActiveConnectionInfo($tabId);

        return $this->json([
            'success' => true,
            'connection' => $activeConnection
        ]);
    }

    /**
     * Disconnect a specific tab
     */
    #[Route('/disconnect', name: 'disconnect', methods: ['POST'])]
    public function disconnect(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $this->connectionService->disconnect($data['tabId'] ?? null);

        return $this->json([
            'success' => true,
            'message' => 'Disconnected successfully'
        ]);
    }
}
