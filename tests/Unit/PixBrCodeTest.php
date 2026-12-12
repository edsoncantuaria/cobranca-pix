<?php

namespace Tests\Unit;

use App\Support\PixBrCode;
use PHPUnit\Framework\TestCase;

class PixBrCodeTest extends TestCase
{
    public function test_fixture_payload_is_reproducible_and_has_a_valid_crc(): void
    {
        $fixture = trim(file_get_contents(__DIR__.'/../../fixtures/pix-payload-demo.txt'));
        $generated = PixBrCode::generate('nulva-demo-fixture-0000', 'Nulva Demonstracao', 'Sao Paulo', 2500, 'NULVADEMO0000000000000001');

        $this->assertSame($fixture, $generated);
        $this->assertTrue(PixBrCode::isValid($fixture));
        $this->assertStringContainsString('br.gov.bcb.pix', $fixture);
        $this->assertStringContainsString('540525.00', $fixture);
    }

    public function test_crc16_matches_the_reference_vector(): void
    {
        // Vetor clássico do CRC-16/CCITT-FALSE
        $this->assertSame('29B1', PixBrCode::crc16('123456789'));
    }

    public function test_tampered_payload_fails_validation(): void
    {
        $fixture = trim(file_get_contents(__DIR__.'/../../fixtures/pix-payload-demo.txt'));
        $this->assertFalse(PixBrCode::isValid(str_replace('25.00', '99.00', $fixture)));
    }

    public function test_names_are_sanitized_to_the_emv_limits(): void
    {
        $code = PixBrCode::generate('k', 'Açaí & Cia Ltda Muito Longa Demais', 'São José dos Pinhais', 100, 'ab-12');
        $this->assertTrue(PixBrCode::isValid($code));
        $this->assertStringContainsString('ACAI  CIA LTDA MUITO L', $code);
    }

    public function test_svg_is_rendered(): void
    {
        $this->assertStringContainsString('<svg', PixBrCode::toSvg('00020126'));
    }
}
