<?php

declare(strict_types=1);

namespace Moox\Connect\Tests\Unit\Jobs;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Moox\Connect\Jobs\PurgeEndpointImportRecordsJob;
use Moox\Connect\Models\ApiConnection;
use Moox\Connect\Models\ApiEndpoint;
use Moox\Connect\Models\ApiImportPayloadChunk;
use Moox\Connect\Models\ApiImportRecord;
use Moox\Connect\Support\JobStatus;
use Moox\Connect\Support\JobStatusManager;
use Moox\Connect\Tests\TestCase;

final class PurgeEndpointImportRecordsJobTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'create_api_connections_table.php.stub',
            'create_api_endpoints_table.php.stub',
            'create_api_import_records_table.php.stub',
            'create_api_import_payload_chunks_table.php.stub',
        ] as $stub) {
            $migration = require dirname(__DIR__, 3).'/database/migrations/'.$stub;
            $migration->up();
        }

        Cache::flush();
    }

    protected function tearDown(): void
    {
        $this->artisan('db:wipe');
        parent::tearDown();
    }

    public function test_it_deletes_records_and_chunks_for_endpoint_only(): void
    {
        $connection = ApiConnection::create([
            'name' => 'Test',
            'base_url' => 'https://example.test',
            'api_type' => 'REST',
            'auth_type' => 'JWT',
            'login_method' => 'none',
            'auth_credentials' => null,
            'headers' => null,
            'status' => 'New',
            'notify_on_failure' => '1',
        ]);

        $endpoint = ApiEndpoint::create([
            'name' => 'To purge',
            'api_connection_id' => $connection->id,
            'path' => '/purge',
            'method' => 'GET',
            'direct_access' => true,
            'variables' => [],
            'response_map' => [],
            'expected_response' => [],
            'field_mappings' => [],
            'transformers' => [],
            'status' => 'active',
            'timeout' => 30,
            'sync_mode' => 'append',
        ]);

        $keep = ApiEndpoint::create([
            'name' => 'Keep',
            'api_connection_id' => $connection->id,
            'path' => '/keep',
            'method' => 'GET',
            'direct_access' => true,
            'variables' => [],
            'response_map' => [],
            'expected_response' => [],
            'field_mappings' => [],
            'transformers' => [],
            'status' => 'active',
            'timeout' => 30,
            'sync_mode' => 'append',
        ]);

        $recordPayload = ['big' => str_repeat('x', 1000)];
        $record = ApiImportRecord::create([
            'api_connection_id' => $connection->id,
            'api_endpoint_id' => $endpoint->id,
            'external_key' => 'a',
            'status' => 'fetched',
            'payload' => $recordPayload,
            'payload_hash' => hash('sha256', json_encode($recordPayload)),
        ]);

        ApiImportPayloadChunk::create([
            'api_import_record_id' => $record->id,
            'chunk_index' => 0,
            'payload_chunk' => json_encode(['part' => 1]),
        ]);

        $otherPayload = ['ok' => true];
        $other = ApiImportRecord::create([
            'api_connection_id' => $connection->id,
            'api_endpoint_id' => $keep->id,
            'external_key' => 'b',
            'status' => 'fetched',
            'payload' => $otherPayload,
            'payload_hash' => hash('sha256', json_encode($otherPayload)),
        ]);

        $statusJobId = (string) Str::uuid();
        $statuses = app(JobStatusManager::class);
        $statuses->create($statusJobId);

        (new PurgeEndpointImportRecordsJob((int) $endpoint->id, $statusJobId, 50))
            ->handle($statuses);

        $status = $statuses->get($statusJobId);

        $this->assertSame(JobStatus::STATUS_COMPLETED, $status->getStatus());
        $this->assertSame(1, $status->getMetadata()['deleted_records'] ?? null);
        $this->assertSame(0, DB::table('api_import_records')->where('api_endpoint_id', $endpoint->id)->count());
        $this->assertSame(0, DB::table('api_import_payload_chunks')->where('api_import_record_id', $record->id)->count());
        $this->assertTrue(DB::table('api_import_records')->where('id', $other->id)->exists());
    }
}
