<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Symfony\Component\HttpFoundation\RequestStack;

class DatabaseConnectionService
{
    private ?Connection $connection = null;

    public function __construct(
        private readonly RequestStack $requestStack
    ) {
    }

    public function testConnection(
        string $host,
        int $port,
        string $database,
        string $username,
        string $password
    ): bool {
        $connectionParams = [
            'driver' => 'pdo_pgsql',
            'host' => $host,
            'port' => $port,
            'dbname' => $database,
            'user' => $username,
            'password' => $password,
        ];

        try {
            $connection = DriverManager::getConnection($connectionParams);
            // Test connection by executing a simple query
            $connection->executeQuery('SELECT 1');
            return true;
        } catch (\Exception $e) {
            throw new \RuntimeException('Connection failed: ' . $e->getMessage());
        }
    }

    public function setConnection(
        string $host,
        int $port,
        string $database,
        string $username,
        string $password
    ): void {
        $connectionParams = [
            'driver' => 'pdo_pgsql',
            'host' => $host,
            'port' => $port,
            'dbname' => $database,
            'user' => $username,
            'password' => $password,
        ];

        try {
            $this->connection = DriverManager::getConnection($connectionParams);
            // Test the connection by executing a simple query
            $this->connection->executeQuery('SELECT 1');

            // Stocker les paramètres de connexion dans la session
            $session = $this->requestStack->getSession();
            $session->set('db_connection', [
                'host' => $host,
                'port' => $port,
                'database' => $database,
                'username' => $username,
                'password' => $password,
            ]);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to establish connection: ' . $e->getMessage());
        }
    }

    public function getConnection(): Connection
    {
        if ($this->connection !== null && $this->connection->isConnected()) {
            return $this->connection;
        }

        // Récupérer la connexion depuis la session
        $session = $this->requestStack->getSession();
        $connectionData = $session->get('db_connection');

        if (!$connectionData) {
            throw new \RuntimeException('No active connection. Please connect first.');
        }

        $this->setConnection(
            $connectionData['host'],
            $connectionData['port'],
            $connectionData['database'],
            $connectionData['username'],
            $connectionData['password']
        );

        return $this->connection;
    }

    public function disconnect(): void
    {
        // Simply remove the connection reference
        // The connection will be closed automatically by PHP garbage collector
        $this->connection = null;

        $session = $this->requestStack->getSession();
        $session->remove('db_connection');
    }

    public function isConnected(): bool
    {
        $session = $this->requestStack->getSession();
        return $session->has('db_connection');
    }
}
