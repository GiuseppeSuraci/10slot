<?php

namespace App\Services\Ingest;

use App\Contracts\JsonParserStrategyInterface;
use Carbon\CarbonImmutable;
use RuntimeException;

class LottoItaliaOgni5JsonParserV1 implements JsonParserStrategyInterface
{
    public function parseResponse(string $responseBody): array
    {
        $decoded = json_decode($responseBody, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Response body is not valid JSON.');
        }

        $compatibilityScore = $this->detectCompatibility($responseBody);
        if ($compatibilityScore < 0.5) {
            throw new RuntimeException('Observed JSON format is incompatible with parser strategy v1.');
        }

        if ($this->isEmptyResponse($responseBody)) {
            return [
                'is_empty' => true,
                'compatibility_score' => $compatibilityScore,
                'warnings' => ['No usable draw found in JSON response.'],
            ];
        }

        $numbers = array_values(array_map('intval', (array) ($decoded['numeriEstratti'] ?? [])));
        $extraNumbers = array_values(array_map('intval', (array) ($decoded['numeriEstrattiOvertime'] ?? [])));
        $progressivo = (int) ($decoded['progressivoGiornaliero'] ?? 0);
        $goldNumber = isset($decoded['numeroSpeciale']) ? (int) $decoded['numeroSpeciale'] : null;
        $doubleGoldNumber = isset($decoded['doppioNumeroSpeciale']) ? (int) $decoded['doppioNumeroSpeciale'] : null;

        if (count($numbers) !== 20) {
            throw new RuntimeException('Observed JSON response does not contain exactly 20 extracted numbers.');
        }

        $drawTimestamp = $this->normalizeTimestamp($decoded['data'] ?? null);
        $numbersSorted = $numbers;
        sort($numbersSorted);

        return [
            'is_empty' => false,
            'compatibility_score' => $compatibilityScore,
            'draw' => [
                'draw_timestamp' => $drawTimestamp,
                'numbers' => $numbers,
                'numbers_sorted' => $numbersSorted,
                'official_progressivo_giornaliero' => $progressivo,
                'source_payload' => [
                    ...$decoded,
                    'official_progressivo_giornaliero' => $progressivo,
                    'max_progressivo_giornaliero' => $decoded['massimoProgressivoGiornaliero'] ?? null,
                    'numbers_sorted' => $numbersSorted,
                    'overtime_numbers' => $extraNumbers,
                    'overtime_numbers_count' => count($extraNumbers),
                    'extra_numbers' => $extraNumbers,
                    'special_number' => $goldNumber,
                    'double_special_number' => $doubleGoldNumber,
                    'gong_number' => isset($decoded['numeroGongEstratto']) ? (int) $decoded['numeroGongEstratto'] : null,
                    'is_special_contest' => (bool) ($decoded['concorsoSpeciale'] ?? false),
                    'gold_number' => $goldNumber,
                    'double_gold_number' => $doubleGoldNumber,
                    'parser_version' => $this->getVersion(),
                    'parse_confidence' => $compatibilityScore,
                    'extraction_mode' => 'tenlotto_5m',
                    'source_response_signature' => hash('sha256', $responseBody),
                ],
                'source_name' => 'lotto_italia_ogni5_json',
                'local_progressive_index' => $progressivo,
                'parser_version' => $this->getVersion(),
                'parse_confidence' => $compatibilityScore,
                'source_response_signature' => hash('sha256', $responseBody),
            ],
            'warnings' => [],
        ];
    }

    public function detectCompatibility(string $responseBody): float
    {
        $decoded = json_decode($responseBody, true);
        if (! is_array($decoded)) {
            return 0.0;
        }

        $score = 0.0;

        if (array_key_exists('numeriEstratti', $decoded) && is_array($decoded['numeriEstratti'])) {
            $score += 0.35;
        }

        if (array_key_exists('numeriEstrattiOvertime', $decoded) && is_array($decoded['numeriEstrattiOvertime'])) {
            $score += 0.15;
        }

        if (array_key_exists('progressivoGiornaliero', $decoded)) {
            $score += 0.15;
        }

        if (array_key_exists('data', $decoded)) {
            $score += 0.15;
        }

        if (array_key_exists('numeroSpeciale', $decoded)) {
            $score += 0.1;
        }

        if (array_key_exists('doppioNumeroSpeciale', $decoded)) {
            $score += 0.1;
        }

        return min(1.0, round($score, 4));
    }

    public function isEmptyResponse(string $responseBody): bool
    {
        $decoded = json_decode($responseBody, true);
        if (! is_array($decoded)) {
            return true;
        }

        $numbers = $decoded['numeriEstratti'] ?? [];

        return ($decoded['data'] ?? null) === null
            || ! is_array($numbers)
            || count($numbers) === 0
            || (int) ($decoded['progressivoGiornaliero'] ?? 0) === 0;
    }

    public function getVersion(): string
    {
        return 'lotto_italia_ogni5_json_v1';
    }

    private function normalizeTimestamp(mixed $rawTimestamp): string
    {
        if (is_numeric($rawTimestamp)) {
            $timestamp = CarbonImmutable::createFromTimestampUTC((int) floor(((int) $rawTimestamp) / 1000))
                ->setTimezone('Europe/Rome')
                ->startOfMinute();

            return $timestamp->toIso8601String();
        }

        if (is_string($rawTimestamp) && $rawTimestamp !== '') {
            return CarbonImmutable::parse($rawTimestamp)->toIso8601String();
        }

        throw new RuntimeException('JSON response does not contain a usable timestamp.');
    }
}
