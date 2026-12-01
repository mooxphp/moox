<?php

declare(strict_types=1);

namespace Moox\Connect\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Moox\Connect\Support\JobStatus;
use Moox\Connect\Support\JobStatusManager;
use Throwable;

final class PurgeEndpointImportRecordsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 0;

    public function __construct(
        private readonly int $endpointId,
        private readonly string $statusJobId,
        private readonly int $chunkSize = 200,
    ) {
        $this->onQueue('default');
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('connect-purge-endpoint-'.$this->endpointId))
                ->dontRelease()
                ->expireAfter(1800),
        ];
    }

    public function handle(JobStatusManager $statuses): void
    {
        $statuses->markStarted($this->statusJobId);

        $deleted = 0;
        $total = (int) DB::table('api_import_records')
            ->where('api_endpoint_id', $this->endpointId)
            ->count();

        try {
            while (true) {
                $ids = DB::table('api_import_records')
                    ->where('api_endpoint_id', $this->endpointId)
                    ->orderBy('id')
                    ->limit($this->chunkSize)
                    ->pluck('id');

                if ($ids->isEmpty()) {
                    break;
                }

                DB::table('api_import_payload_chunks')
                    ->whereIn('api_import_record_id', $ids)
                    ->delete();

                $deleted += DB::table('api_import_records')
                    ->whereIn('id', $ids)
                    ->delete();

                if ($total > 0) {
                    $statuses->updateProgress(
                        $this->statusJobId,
                        min(99, (int) floor(($deleted / $total) * 100)),
                    );
                }
            }

            $status = $statuses->get($this->statusJobId);
            $statuses->update(
                $status
                    ->withStatus(JobStatus::STATUS_COMPLETED)
                    ->withProgress(100)
                    ->withMetadata([
                        'endpoint_id' => $this->endpointId,
                        'deleted_records' => $deleted,
                        'completed_at' => now()->toIso8601String(),
                    ]),
            );
        } catch (Throwable $exception) {
            $statuses->markFailed($this->statusJobId, $exception->getMessage());

            throw $exception;
        }
    }
}
