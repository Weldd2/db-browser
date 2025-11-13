<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Symfony\Component\HttpFoundation\RequestStack;

class DatabaseConnectionService
{
    private array $connections = []; // tabId => Connection
    private const SESSION_KEY_CONNECTIONS = 'db_connections';
    private const SESSION_KEY_ACTIVE_CONNECTIONS = 'db_active_connections'; // tabId => connection info

    public function __construct(
        private readonly RequestStack $requestStack
    ) {
    }

    /**
     * Test a connection without persisting it
     */
    public function testConnection(
        string $host,
        int $port,
        string $username,
        string $password,
        ?string $database = null
    ): bool {
        $connectionParams = [
            'driver' => 'pdo_pgsql',
            'host' => $host,
            'port' => $port,
            'user' => $username,
            'password' => $password,
        ];

        // Connect to default 'postgres' database for testing if no database specified
        if ($database !== null) {
            $connectionParams['dbname'] = $database;
        } else {
            $connectionParams['dbname'] = 'postgres';
        }

        try {
            $connection = DriverManager::getConnection($connectionParams);
            // Test connection by executing a simple query
            $connection->executeQuery('SELECT 1');
            return true;
        } catch (\Exception $e) {
            throw new \RuntimeException('Connection failed: ' . $e->getMessage());
        }
    }

    /**
     * Save a connection configuration (host/port)
     */
    public function saveConnection(string $connectionName, string $host, int $port): void
    {
        $session = $this->requestStack->getSession();
        $connections = $session->get(self::SESSION_KEY_CONNECTIONS, []);

        $connections[$connectionName] = [
            'host' => $host,
            'port' => $port,
            'users' => [] // Store users used with this connection
        ];

        $session->set(self::SESSION_KEY_CONNECTIONS, $connections);
    }

    /**
     * Get all saved connections
     */
    public function getConnections(): array
    {
        $session = $this->requestStack->getSession();
        return $session->get(self::SESSION_KEY_CONNECTIONS, []);
    }

    /**
     * Save a user for a specific connection
     */
    public function saveUser(string $connectionName, string $username, string $password): void
    {
        $session = $this->requestStack->getSession();
        $connections = $session->get(self::SESSION_KEY_CONNECTIONS, []);

        if (!isset($connections[$connectionName])) {
            throw new \RuntimeException("Connection '$connectionName' not found");
        }

        // Add user to the connection if not already present
        if (!in_array($username, $connections[$connectionName]['users'])) {
            $connections[$connectionName]['users'][] = $username;
        }

        // Store the password separately (indexed by connection:user)
        $userKey = $connectionName . ':' . $username;
        $session->set('user_password_' . $userKey, $password);

        $session->set(self::SESSION_KEY_CONNECTIONS, $connections);
    }

    /**
     * Get users for a specific connection
     */
    public function getUsersForConnection(string $connectionName): array
    {
        $connections = $this->getConnections();
        return $connections[$connectionName]['users'] ?? [];
    }

    /**
     * Set the active connection (connection + user + database) for a specific tab
     */
    public function setActiveConnection(string $connectionName, string $username, string $database, ?string $tabId = null): void
    {
        $session = $this->requestStack->getSession();
        $connections = $session->get(self::SESSION_KEY_CONNECTIONS, []);

        if (!isset($connections[$connectionName])) {
            throw new \RuntimeException("Connection '$connectionName' not found");
        }

        $connection = $connections[$connectionName];
        $userKey = $connectionName . ':' . $username;
        $password = $session->get('user_password_' . $userKey);

        if (!$password) {
            throw new \RuntimeException("No password found for user '$username' on connection '$connectionName'");
        }

        // Create actual connection
        $connectionParams = [
            'driver' => 'pdo_pgsql',
            'host' => $connection['host'],
            'port' => $connection['port'],
            'dbname' => $database,
            'user' => $username,
            'password' => $password,
        ];

        try {
            $newConnection = DriverManager::getConnection($connectionParams);
            $newConnection->executeQuery('SELECT 1');

            $tabKey = $tabId ?? 'default';
            $this->connections[$tabKey] = $newConnection;

            // Store connection info in session
            $activeConnections = $session->get(self::SESSION_KEY_ACTIVE_CONNECTIONS, []);
            $activeConnections[$tabKey] = [
                'connectionName' => $connectionName,
                'username' => $username,
                'database' => $database,
            ];
            $session->set(self::SESSION_KEY_ACTIVE_CONNECTIONS, $activeConnections);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to establish connection: ' . $e->getMessage());
        }
    }

    /**
     * Get the active database connection for a specific tab
     */
    public function getConnection(?string $tabId = null): Connection
    {
        $tabKey = $tabId ?? 'default';

        if (isset($this->connections[$tabKey]) && $this->connections[$tabKey]->isConnected()) {
            return $this->connections[$tabKey];
        }

        $session = $this->requestStack->getSession();
        $activeConnections = $session->get(self::SESSION_KEY_ACTIVE_CONNECTIONS, []);

        if (!isset($activeConnections[$tabKey])) {
            throw new \RuntimeException('No active connection for this tab. Please connect first.');
        }

        $activeConnection = $activeConnections[$tabKey];

        // Reconnect using stored info
        $this->setActiveConnection(
            $activeConnection['connectionName'],
            $activeConnection['username'],
            $activeConnection['database'],
            $tabId
        );

        return $this->connections[$tabKey];
    }

    /**
     * Get active connection info for a specific tab
     */
    public function getActiveConnectionInfo(?string $tabId = null): ?array
    {
        $session = $this->requestStack->getSession();
        $activeConnections = $session->get(self::SESSION_KEY_ACTIVE_CONNECTIONS, []);
        $tabKey = $tabId ?? 'default';
        return $activeConnections[$tabKey] ?? null;
    }

    /**
     * List available databases for current connection
     */
    public function listDatabases(string $connectionName, string $username): array
    {
        $session = $this->requestStack->getSession();
        $connections = $session->get(self::SESSION_KEY_CONNECTIONS, []);

        if (!isset($connections[$connectionName])) {
            throw new \RuntimeException("Connection '$connectionName' not found");
        }

        $connection = $connections[$connectionName];
        $userKey = $connectionName . ':' . $username;
        $password = $session->get('user_password_' . $userKey);

        if (!$password) {
            throw new \RuntimeException("No password found for user '$username'");
        }

        // Connect to postgres database to list all databases
        $connectionParams = [
            'driver' => 'pdo_pgsql',
            'host' => $connection['host'],
            'port' => $connection['port'],
            'dbname' => 'postgres',
            'user' => $username,
            'password' => $password,
        ];

        try {
            $conn = DriverManager::getConnection($connectionParams);
            $result = $conn->executeQuery(
                "SELECT datname FROM pg_database WHERE datistemplate = false ORDER BY datname"
            );

            return array_map(fn($row) => $row['datname'], $result->fetchAllAssociative());
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to list databases: ' . $e->getMessage());
        }
    }

    /**
     * Switch to a different database for a specific tab
     */
    public function switchDatabase(string $database, ?string $tabId = null): void
    {
        $session = $this->requestStack->getSession();
        $activeConnections = $session->get(self::SESSION_KEY_ACTIVE_CONNECTIONS, []);
        $tabKey = $tabId ?? 'default';

        if (!isset($activeConnections[$tabKey])) {
            throw new \RuntimeException('No active connection for this tab');
        }

        $activeConnection = $activeConnections[$tabKey];

        $this->setActiveConnection(
            $activeConnection['connectionName'],
            $activeConnection['username'],
            $database,
            $tabId
        );
    }

    /**
     * Disconnect a specific tab
     */
    public function disconnect(?string $tabId = null): void
    {
        $tabKey = $tabId ?? 'default';

        if (isset($this->connections[$tabKey])) {
            unset($this->connections[$tabKey]);
        }

        $session = $this->requestStack->getSession();
        $activeConnections = $session->get(self::SESSION_KEY_ACTIVE_CONNECTIONS, []);

        if (isset($activeConnections[$tabKey])) {
            unset($activeConnections[$tabKey]);
            $session->set(self::SESSION_KEY_ACTIVE_CONNECTIONS, $activeConnections);
        }
    }

    /**
     * Check if there's an active connection for a specific tab
     */
    public function isConnected(?string $tabId = null): bool
    {
        $session = $this->requestStack->getSession();
        $activeConnections = $session->get(self::SESSION_KEY_ACTIVE_CONNECTIONS, []);
        $tabKey = $tabId ?? 'default';
        return isset($activeConnections[$tabKey]);
    }
}
