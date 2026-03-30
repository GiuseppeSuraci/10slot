<?php

namespace App\Http\Controllers\Api;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DevOfficialSourceController extends Controller
{
    private const BASE_START_TS = '2026-03-29T09:00:00+00:00';

    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'source' => 'dev_official_source',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function draws(Request $request): JsonResponse
    {
        $startTs = $request->query('start_ts');
        $endTs = $request->query('end_ts');

        $draws = $this->generateDraws()
            ->filter(function (array $draw) use ($startTs, $endTs): bool {
                $drawTs = CarbonImmutable::parse((string) $draw['draw_timestamp']);

                if ($startTs !== null && $drawTs->lte(CarbonImmutable::parse((string) $startTs))) {
                    return false;
                }

                if ($endTs !== null && $drawTs->gt(CarbonImmutable::parse((string) $endTs))) {
                    return false;
                }

                return true;
            })
            ->values()
            ->all();

        return response()->json([
            'draws' => $draws,
            'meta' => [
                'source' => 'dev_official_source',
                'count' => count($draws),
            ],
        ]);
    }

    public function latest(): JsonResponse
    {
        $latest = $this->generateDraws()
            ->sortBy('draw_timestamp')
            ->values()
            ->last();

        return response()->json([
            'draws' => $latest ? [$latest] : [],
            'meta' => [
                'source' => 'dev_official_source',
            ],
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function generateDraws(): Collection
    {
        $start = CarbonImmutable::parse(self::BASE_START_TS);
        $end = now()->utc()->startOfMinute()->subMinutes(now()->minute % 5);
        $draws = [];

        for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addMinutes(5)) {
            $numbers = $this->generateNumbersForTimestamp($cursor);
            $extraNumbers = $this->generateExtraNumbers($numbers, $cursor);
            $goldNumber = $this->generateGoldNumber($numbers, $cursor);
            $doubleGoldNumbers = $this->generateDoubleGoldNumbers($numbers, $goldNumber, $cursor);

            $draws[] = [
                'draw_timestamp' => $cursor->toIso8601String(),
                'numbers' => $numbers,
                'extra_numbers' => $extraNumbers,
                'gold_number' => $goldNumber,
                'double_gold_numbers' => $doubleGoldNumbers,
                'source_name' => 'dev_official_source',
            ];
        }

        return collect($draws);
    }

    /**
     * @return array<int, int>
     */
    private function generateNumbersForTimestamp(CarbonImmutable $timestamp): array
    {
        $slotSeed = intdiv($timestamp->timestamp, 300);
        $start = ($slotSeed % 90) + 1;
        $numbers = [];

        for ($index = 0; $index < 20; $index++) {
            $numbers[] = (($start - 1 + ($index * 7)) % 90) + 1;
        }

        sort($numbers);

        return $numbers;
    }

    /**
     * @param  array<int, int>  $numbers
     * @return array<int, int>
     */
    private function generateExtraNumbers(array $numbers, CarbonImmutable $timestamp): array
    {
        $available = array_values(array_diff(range(1, 90), $numbers));
        $slotSeed = intdiv($timestamp->timestamp, 300);
        $extraNumbers = [];

        for ($offset = 0; count($extraNumbers) < 15 && count($available) > count($extraNumbers); $offset++) {
            $candidate = $available[($slotSeed + ($offset * 7)) % count($available)];

            if (! in_array($candidate, $extraNumbers, true)) {
                $extraNumbers[] = $candidate;
            }
        }

        sort($extraNumbers);

        return $extraNumbers;
    }

    /**
     * @param  array<int, int>  $numbers
     */
    private function generateGoldNumber(array $numbers, CarbonImmutable $timestamp): int
    {
        $slotSeed = intdiv($timestamp->timestamp, 300);

        return $numbers[$slotSeed % count($numbers)];
    }

    /**
     * @param  array<int, int>  $numbers
     * @return array<int, int>
     */
    private function generateDoubleGoldNumbers(array $numbers, int $goldNumber, CarbonImmutable $timestamp): array
    {
        $candidatePool = array_values(array_diff($numbers, [$goldNumber]));
        $slotSeed = intdiv($timestamp->timestamp, 300);
        $secondGold = $candidatePool[($slotSeed * 5) % count($candidatePool)];
        $doubleGoldNumbers = [$goldNumber, $secondGold];

        sort($doubleGoldNumbers);

        return $doubleGoldNumbers;
    }
}
