<?php

namespace App\DTOs\Ingest;

final readonly class IngestDrawBatchData
{
    /**
     * @param  array<int, IngestDrawItemData>  $items
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public string $sourceCode,
        public array $items,
        public array $meta = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        $items = array_map(
            static fn (array $item): IngestDrawItemData => IngestDrawItemData::fromArray($item),
            $payload['items'] ?? $payload['draws'] ?? []
        );

        return new self(
            sourceCode: (string) ($payload['source_code'] ?? 'local_demo_json'),
            items: $items,
            meta: (array) ($payload['meta'] ?? []),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toContractPayload(): array
    {
        return [
            'source_code' => $this->sourceCode,
            'draws' => array_map(
                static fn (IngestDrawItemData $item): array => $item->toArray(),
                $this->items
            ),
        ];
    }
}
