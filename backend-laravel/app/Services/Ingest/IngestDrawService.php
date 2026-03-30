<?php

namespace App\Services\Ingest;

use App\DTOs\Ingest\IngestDrawBatchData;
use App\Repositories\DataSourceRepository;
use App\Services\AuditLogService;
use App\Services\Ingest\Importers\LocalCsvImporter;
use App\Services\Ingest\Importers\LocalJsonImporter;
use App\Support\QuantServiceClient;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class IngestDrawService
{
    public function __construct(
        private readonly LocalJsonImporter $localJsonImporter,
        private readonly LocalCsvImporter $localCsvImporter,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly IngestRunService $ingestRunService,
        private readonly DataNormalizer $dataNormalizer,
        private readonly DrawValidator $drawValidator,
        private readonly DrawPersistenceService $drawPersistenceService,
        private readonly AuditLogService $auditLogService,
        private readonly QuantServiceClient $quantServiceClient,
    ) {
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function ingestFromJsonEnvelope(array $envelope, string $requestId): array
    {
        return $this->ingest($this->localJsonImporter->parse($envelope), $requestId, $envelope);
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function ingestFromCsvEnvelope(array $envelope, string $requestId): array
    {
        return $this->ingest($this->localCsvImporter->parse($envelope), $requestId, $envelope);
    }

    /**
     * @param  array<string, mixed>  $rawEnvelope
     * @return array<string, mixed>
     */
    private function ingest(IngestDrawBatchData $batch, string $requestId, array $rawEnvelope): array
    {
        $dataSource = $this->dataSourceRepository->findByCodeOrFail($batch->sourceCode);
        $ingestRun = $this->ingestRunService->start($dataSource, 'manual_import', ['request_id' => $requestId]);

        $this->auditLogService->log(
            action: 'ingest.run.started',
            entityType: 'ingest_run',
            entityId: $ingestRun->id,
            after: $ingestRun->toArray(),
            context: ['request_id' => $requestId, 'source_code' => $batch->sourceCode],
        );

        $this->validateWithQuantService($batch, $requestId, $ingestRun->id, $rawEnvelope);

        $inserted = 0;
        $duplicates = 0;
        $rejected = 0;
        $errors = [];

        foreach ($batch->items as $rawItem) {
            $normalized = $this->dataNormalizer->normalize($rawItem->toArray(), $dataSource->name);
            $validationErrors = $this->drawValidator->validate($normalized);

            if ($validationErrors !== []) {
                $errors[] = [
                    'draw_timestamp' => $normalized->drawTimestamp,
                    'errors' => $validationErrors,
                ];
            }

            $result = $this->drawPersistenceService->persist($ingestRun, $dataSource, $normalized, $validationErrors);
            $inserted += $result['inserted'];
            $duplicates += $result['duplicates'];
            $rejected += $result['rejected'];
        }

        $ingestRun = $this->ingestRunService->complete(
            ingestRun: $ingestRun,
            fetchedCount: count($batch->items),
            insertedCount: $inserted,
            rejectedCount: $rejected,
            duplicateCount: $duplicates,
            meta: ['request_id' => $requestId],
            errorSummary: $errors === [] ? null : json_encode($errors, JSON_THROW_ON_ERROR),
        );

        $this->auditLogService->log(
            action: 'ingest.run.completed',
            entityType: 'ingest_run',
            entityId: $ingestRun->id,
            after: $ingestRun->toArray(),
            context: ['request_id' => $requestId],
        );

        Log::info('ingest.run.completed', [
            'request_id' => $requestId,
            'ingest_run_id' => $ingestRun->id,
            'fetched_count' => count($batch->items),
            'inserted_count' => $inserted,
            'duplicate_count' => $duplicates,
            'rejected_count' => $rejected,
        ]);

        return [
            'status' => 'accepted',
            'request_id' => $requestId,
            'run_id' => $ingestRun->id,
            'summary' => [
                'fetched_count' => count($batch->items),
                'inserted_count' => $inserted,
                'duplicate_count' => $duplicates,
                'rejected_count' => $rejected,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawEnvelope
     */
    private function validateWithQuantService(IngestDrawBatchData $batch, string $requestId, string $runId, array $rawEnvelope): void
    {
        if (! config('services.quant.validate_ingest')) {
            return;
        }

        $envelope = [
            'contract_version' => config('services.quant.contract_version'),
            'request_id' => $requestId,
            'run_id' => $runId,
            'feature_set_version' => null,
            'dataset_range' => null,
            'payload' => $batch->toContractPayload(),
            'meta' => $rawEnvelope['meta'] ?? [],
        ];

        $response = $this->quantServiceClient->validateIngestPayload($envelope);
        if (! ($response['successful'] ?? false)) {
            throw new RuntimeException('quant-service validation failed');
        }

        if (($response['body']['payload']['valid'] ?? false) !== true) {
            throw new RuntimeException('quant-service rejected the ingest payload');
        }
    }
}
