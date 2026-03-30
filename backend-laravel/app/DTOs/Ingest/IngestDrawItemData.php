<?php

namespace App\DTOs\Ingest;

final readonly class IngestDrawItemData
{
    /**
     * @param  array<int, int>  $numbers
     * @param  array<string, mixed>  $sourcePayload
     */
    public function __construct(
        public string $drawTimestamp,
        public array $numbers,
        public array $sourcePayload,
        public string $sourceName,
        public string $rowChecksum,
        public string $validationStatus = 'pending',
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            drawTimestamp: (string) ($payload['draw_timestamp'] ?? $payload['draw_ts'] ?? $payload['timestamp'] ?? ''),
            numbers: array_map('intval', $payload['numbers'] ?? []),
            sourcePayload: (array) ($payload['source_payload'] ?? $payload),
            sourceName: (string) ($payload['source_name'] ?? 'local'),
            rowChecksum: (string) ($payload['row_checksum'] ?? ''),
            validationStatus: (string) ($payload['validation_status'] ?? 'pending'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'draw_timestamp' => $this->drawTimestamp,
            'numbers' => $this->numbers,
            'source_payload' => $this->sourcePayload,
            'source_name' => $this->sourceName,
            'row_checksum' => $this->rowChecksum,
            'validation_status' => $this->validationStatus,
            'official_progressivo_giornaliero' => $this->sourcePayload['official_progressivo_giornaliero'] ?? null,
        ];
    }
}
