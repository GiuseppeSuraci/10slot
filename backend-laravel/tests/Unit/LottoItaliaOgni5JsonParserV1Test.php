<?php

namespace Tests\Unit;

use App\Services\Ingest\LottoItaliaOgni5JsonParserV1;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class LottoItaliaOgni5JsonParserV1Test extends TestCase
{
    public function test_json_parser_extracts_20_numbers(): void
    {
        $parser = new LottoItaliaOgni5JsonParserV1();
        $result = $parser->parseResponse($this->validPayload());

        $this->assertCount(20, $result['draw']['numbers']);
    }

    public function test_json_parser_extracts_progressivo(): void
    {
        $parser = new LottoItaliaOgni5JsonParserV1();
        $result = $parser->parseResponse($this->validPayload(26));

        $this->assertSame(26, $result['draw']['official_progressivo_giornaliero']);
    }

    public function test_json_parser_handles_empty_response(): void
    {
        $parser = new LottoItaliaOgni5JsonParserV1();

        $this->assertTrue($parser->isEmptyResponse(json_encode([
            'data' => null,
            'progressivoGiornaliero' => 0,
            'numeriEstratti' => [],
            'numeriEstrattiOvertime' => [],
            'numeroSpeciale' => null,
            'doppioNumeroSpeciale' => null,
        ], JSON_THROW_ON_ERROR)));
    }

    public function test_json_parser_fails_safely_on_format_change(): void
    {
        $parser = new LottoItaliaOgni5JsonParserV1();

        $this->assertLessThan(0.5, $parser->detectCompatibility('{"foo":"bar"}'));
        $this->expectException(RuntimeException::class);
        $parser->parseResponse('{"foo":"bar"}');
    }

    private function validPayload(int $progressivo = 1): string
    {
        return json_encode([
            'data' => 1774829100000,
            'progressivoGiornaliero' => $progressivo,
            'numeriEstratti' => array_map(static fn (int $value) => (string) $value, range(1, 20)),
            'numeriEstrattiOvertime' => array_map(static fn (int $value) => (string) $value, range(21, 35)),
            'numeroSpeciale' => 36,
            'doppioNumeroSpeciale' => 37,
            'numeroGongEstratto' => null,
            'concorsoSpeciale' => false,
        ], JSON_THROW_ON_ERROR);
    }
}
