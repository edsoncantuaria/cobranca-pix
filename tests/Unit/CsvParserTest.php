<?php

namespace Tests\Unit;

use App\Services\Statement\CsvParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CsvParserTest extends TestCase
{
    public function test_parses_semicolon_csv_with_brazilian_decimal(): void
    {
        $csv = "\xEF\xBB\xBFData;Histórico;Valor\n01/04/2026;PIX recebido - Marina;25,00\n02/04/2026;Tarifa;-10,00\n";

        $result = (new CsvParser)->parse($csv);

        $this->assertCount(1, $result['lines']);
        $this->assertSame(1, $result['debits_ignored']);
        $this->assertSame(2500, $result['lines'][0]->amountCents);
        $this->assertSame('2026-04-01', $result['lines'][0]->date->toDateString());
        $this->assertSame('PIX recebido - Marina', $result['lines'][0]->memo);
    }

    public function test_parses_comma_delimiter_and_iso_date(): void
    {
        $csv = "date,description,amount\n2026-04-03,PIX BRUNO,650.00\n2026-04-04,DEBITO,-5.00\n";

        $result = (new CsvParser)->parse($csv);

        $this->assertCount(1, $result['lines']);
        $this->assertSame(65000, $result['lines'][0]->amountCents);
        $this->assertSame('2026-04-03', $result['lines'][0]->date->toDateString());
    }

    public function test_handles_thousand_separator_and_decimal_comma(): void
    {
        $csv = "Data;Descrição;Valor\n01/04/2026;Pagamento;1.234,56\n";

        $result = (new CsvParser)->parse($csv);

        $this->assertSame(123456, $result['lines'][0]->amountCents);
    }

    public function test_supports_separate_credit_debit_columns(): void
    {
        $csv = "Data;Histórico;Crédito;Débito\n01/04/2026;PIX recebido;100,00;\n02/04/2026;Tarifa;;5,00\n";

        $result = (new CsvParser)->parse($csv);

        $this->assertCount(1, $result['lines']);
        $this->assertSame(10000, $result['lines'][0]->amountCents);
        $this->assertSame(1, $result['debits_ignored']);
    }

    public function test_detects_columns_with_accent_and_case_variations(): void
    {
        $csv = "DATA DO LANÇAMENTO;HISTÓRICO;VALOR (R$)\n05/04/2026;Crédito PIX;80,00\n";

        $result = (new CsvParser)->parse($csv);

        $this->assertCount(1, $result['lines']);
        $this->assertSame(8000, $result['lines'][0]->amountCents);
    }

    public function test_empty_file_throws_clear_error(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('vazio');

        (new CsvParser)->parse('');
    }

    public function test_invalid_csv_without_columns_throws_clear_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new CsvParser)->parse("foo;bar\n1;2\n");
    }

    public function test_repeated_lines_get_stable_distinct_ids(): void
    {
        $csv = "Data;Histórico;Valor\n01/04/2026;PIX;10,00\n01/04/2026;PIX;10,00\n";

        $result = (new CsvParser)->parse($csv);

        $this->assertCount(2, $result['lines']);
        $this->assertNotSame($result['lines'][0]->externalId, $result['lines'][1]->externalId);
    }
}
