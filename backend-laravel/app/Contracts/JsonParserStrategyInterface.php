<?php

namespace App\Contracts;

interface JsonParserStrategyInterface
{
    /**
     * @return array<string, mixed>
     */
    public function parseResponse(string $responseBody): array;

    public function detectCompatibility(string $responseBody): float;

    public function isEmptyResponse(string $responseBody): bool;

    public function getVersion(): string;
}
