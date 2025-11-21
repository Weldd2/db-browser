<?php

namespace App\Tests\Service;

use App\Service\DatabaseConnectionService;
use App\Service\DatabaseRowService;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

class DatabaseRowServiceTest extends TestCase
{
    private DatabaseRowService $service;
    private Connection|\PHPUnit\Framework\MockObject\MockObject $connection;
    private DatabaseConnectionService|\PHPUnit\Framework\MockObject\MockObject $connectionService;

    protected function setUp(): void
    {
        $this->connection = $this->createMock(Connection::class);
        $this->connectionService = $this->createMock(DatabaseConnectionService::class);
        $this->connectionService->method('getConnection')->willReturn($this->connection);

        $this->service = new DatabaseRowService($this->connectionService);
    }

    public function testSaveRowChangesWithNoUpdates(): void
    {
        $data = [
            'schema' => 'public',
            'table' => 'users',
            'updates' => [],
            'rows' => [['id' => 1, 'name' => 'John']],
            'columns' => ['id', 'name'],
        ];

        $result = $this->service->saveRowChanges($data);

        $this->assertTrue($result['success']);
        $this->assertEquals(0, $result['affected_rows']);
        $this->assertStringContainsString('No updates to process', $result['message']);
    }

    public function testSaveRowChangesRequiresSchema(): void
    {
        $this->expectException(\RuntimeException::class);

        $data = [
            'table' => 'users',
            'updates' => [],
            'rows' => [],
            'columns' => [],
        ];

        // This will throw because schema is missing when trying to find primary key
        $this->service->saveRowChanges($data);
    }
}
