<?php

declare(strict_types=1);

namespace Moox\Connect\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Moox\Connect\Models\ApiEndpoint;
use Moox\Connect\Models\ApiImportRecord;
use Moox\Connect\Models\ApiLog;
use Moox\Connect\Traits\ConfiguresConnectQueue;

final class PruneMissingDetailRecordsJob implements ShouldQueue
{
    use ConfiguresConnectQueue;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private const PAGE_SIZE = 200;

    /**
     * @param  array<string, array<int, string>>  $seenKeysByScope
     */
    public function __construct(
        private int $detailEndpointId,
        private array $seenKeysByScope,
        private ?string $batchId = null,
        private int $scopeOffset = 0,
        private int $afterId = 0,
    ) {
        $this->configureConnectQueue('finalize_detail', $this->detailEndpointId);
    }

    public function handle(): void
    {
        $endpoint = ApiEndpoint::query()->find($this->detailEndpointId);

        if (! $endpoint) {
            return;
        }

        $scopes = [];

        foreach ($this->seenKeysByScope as $scopeKey => $keys) {
            if (! is_array($keys) || $keys === []) {
                continue;
            }

            $scopes[] = [
                'key' => (string) $scopeKey,
                'seen' => array_fill_keys(array_values(array_unique($keys)), true),
            ];
        }

        if (! isset($scopes[$this->scopeOffset])) {
            $this->logCompleted($endpoint);

            return;
        }

        $scope = $scopes[$this->scopeOffset];

        $query = ApiImportRecord::query()
            ->where('api_endpoint_id', $endpoint->id)
            ->where('id', '>', $this->afterId)
            ->orderBy('id')
            ->limit(self::PAGE_SIZE);

        if ($scope['key'] === '__null') {
            $query->whereNull('sync_scope_hash');
        } else {
            $query->where('sync_scope_hash', $scope['key']);
        }

        $records = $query->get(['id', 'external_key']);

        if ($records->isEmpty()) {
            self::dispatch(
                $this->detailEndpointId,
                $this->seenKeysByScope,
                $this->batchId,
                $this->scopeOffset + 1,
            );

            return;
        }

        $ids = [];

        foreach ($records as $record) {
            if (! isset($scope['seen'][(string) $record->external_key])) {
                $ids[] = $record->id;
            }
        }

        if ($ids !== []) {
            ApiImportRecord::query()->whereIn('id', $ids)->delete();
        }

        self::dispatch(
            $this->detailEndpointId,
            $this->seenKeysByScope,
            $this->batchId,
            $this->scopeOffset,
            (int) $records->last()->id,
        );
    }

    private function logCompleted(ApiEndpoint $endpoint): void
    {
        ApiLog::create([
            'api_connection_id' => $endpoint->api_connection_id,
            'endpoint_id' => $endpoint->id,
            'trigger' => 'SYSTEM',
            'request_data' => [
                'type' => 'job',
                'job' => self::class,
                'batch_id' => $this->batchId,
            ],
            'response_data' => [
                'event' => 'detail_sync_prune_completed',
                'scopes' => count($this->seenKeysByScope),
            ],
            'status_code' => '200',
            'error_message' => null,
        ]);
    }
}
