<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    /** @return array<string, array{string, ?int}> */
    public static function inputs(): array
    {
        return [
            'virgula' => ['25,00', 2500], 'simbolo' => ['R$ 1.250,50', 125050], 'ponto decimal' => ['25.5', 2550],
            'milhar com ponto' => ['1.250', 125000], 'inteiro' => ['25', 2500], 'texto' => ['abc', null], 'vazio' => ['', null],
            'negativo' => ['-5', null], 'dois decimais ponto' => ['1.2.3', null],
        ];
    }

    #[DataProvider('inputs')]
    public function test_parse(string $in, ?int $expected): void
    {
        $this->assertSame($expected, Money::parse($in));
    }

    public function test_format(): void
    {
        $this->assertSame('R$ 1.240,00', Money::format(124000));
        $this->assertSame('R$ 0,05', Money::format(5));
    }
}
