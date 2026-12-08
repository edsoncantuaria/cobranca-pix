<?php

namespace Tests\Unit;

use App\Support\PixKey;
use PHPUnit\Framework\TestCase;

class PixKeyTest extends TestCase
{
    public function test_accepts_valid_cpf_cnpj_email_phone_and_uuid(): void
    {
        $this->assertSame('52998224725', PixKey::normalize('529.982.247-25'));
        $this->assertSame('11222333000181', PixKey::normalize('11.222.333/0001-81'));
        $this->assertSame('financeiro@studio.example', PixKey::normalize('  Financeiro@Studio.Example '));
        $this->assertSame('+5511999998888', PixKey::normalize('+55 (11) 99999-8888'));
        $this->assertSame('+5511999998888', PixKey::normalize('(11) 99999-8888'));
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', PixKey::normalize('123E4567-E89B-12D3-A456-426614174000'));
    }

    public function test_rejects_invalid_keys(): void
    {
        $this->assertNull(PixKey::normalize(''));
        $this->assertNull(PixKey::normalize('111.111.111-11'));
        $this->assertNull(PixKey::normalize('12345678900'));
        $this->assertNull(PixKey::normalize('11.222.333/0001-00'));
        $this->assertNull(PixKey::normalize('invalido'));
        $this->assertNull(PixKey::normalize('+14155552671'));
    }
}
