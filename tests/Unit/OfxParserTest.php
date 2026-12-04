<?php

namespace Tests\Unit;

use App\Services\Statement\OfxParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class OfxParserTest extends TestCase
{
    public function test_parses_sgml_ofx_and_extracts_credit_lines(): void
    {
        $ofx = <<<'OFX'
OFXHEADER:100
DATA:OFXSGML
VERSION:102
CHARSET:1252

<OFX>
<BANKMSGSRSV1>
<STMTTRNRS>
<STMTRS>
<BANKTRANLIST>
<STMTTRN>
<TRNTYPE>CREDIT
<DTPOSTED>20260401120000
<TRNAMT>25,00
<FITID>ABC123
<MEMO>PIX RECEBIDO - MARINA COSTA
</STMTTRN>
<STMTTRN>
<TRNTYPE>DEBIT
<DTPOSTED>20260402
<TRNAMT>-50.00
<FITID>ABC124
<MEMO>TARIFA
</STMTTRN>
</BANKTRANLIST>
</STMTRS>
</STMTTRNRS>
</BANKMSGSRSV1>
</OFX>
OFX;

        $result = (new OfxParser)->parse($ofx);

        $this->assertCount(1, $result['lines']);
        $this->assertSame(1, $result['debits_ignored']);
        $line = $result['lines'][0];
        $this->assertSame(2500, $line->amountCents);
        $this->assertSame('ABC123', $line->externalId);
        $this->assertSame('2026-04-01', $line->date->toDateString());
        $this->assertStringContainsString('MARINA', $line->memo);
    }

    public function test_parses_xml_ofx_2(): void
    {
        $ofx = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKTRANLIST>'
            .'<STMTTRN><TRNTYPE>CREDIT</TRNTYPE><DTPOSTED>20260403</DTPOSTED><TRNAMT>650.00</TRNAMT><FITID>X1</FITID><NAME>BRUNO</NAME></STMTTRN>'
            .'</BANKTRANLIST></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>';

        $result = (new OfxParser)->parse($ofx);

        $this->assertCount(1, $result['lines']);
        $this->assertSame(65000, $result['lines'][0]->amountCents);
        $this->assertSame('BRUNO', $result['lines'][0]->memo);
        $this->assertSame('2026-04-03', $result['lines'][0]->date->toDateString());
    }

    public function test_converts_iso_8859_1_to_utf8(): void
    {
        $ofx = "OFXHEADER:100\nCHARSET:1252\n\n<OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKTRANLIST>"
            .'<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20260401<TRNAMT>10.00<FITID>A1<MEMO>MANUTENÇÃO</STMTTRN>'
            .'</BANKTRANLIST></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>';
        $bytes = iconv('UTF-8', 'ISO-8859-1', $ofx);

        $result = (new OfxParser)->parse($bytes);

        $this->assertSame('MANUTENÇÃO', $result['lines'][0]->memo);
    }

    public function test_ignores_debit_lines_and_counts_them(): void
    {
        $ofx = '<OFX><BANKTRANLIST>'
            .'<STMTTRN><TRNTYPE>DEBIT<DTPOSTED>20260401<TRNAMT>-10.00<FITID>D1<MEMO>SAQUE</STMTTRN>'
            .'<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20260401<TRNAMT>30.00<FITID>C1<MEMO>PIX</STMTTRN>'
            .'</BANKTRANLIST></OFX>';

        $result = (new OfxParser)->parse($ofx);

        $this->assertCount(1, $result['lines']);
        $this->assertSame(1, $result['debits_ignored']);
        $this->assertSame(3000, $result['lines'][0]->amountCents);
    }

    public function test_repeated_fitid_is_kept_as_external_id(): void
    {
        $ofx = '<OFX><BANKTRANLIST>'
            .'<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20260401<TRNAMT>10.00<FITID>SAME<MEMO>A</STMTTRN>'
            .'<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20260402<TRNAMT>20.00<FITID>SAME<MEMO>B</STMTTRN>'
            .'</BANKTRANLIST></OFX>';

        $result = (new OfxParser)->parse($ofx);

        $this->assertCount(2, $result['lines']);
        $this->assertSame('SAME', $result['lines'][0]->externalId);
        $this->assertSame('SAME', $result['lines'][1]->externalId);
    }

    public function test_generates_stable_external_id_when_fitid_missing(): void
    {
        $ofx = '<OFX><BANKTRANLIST>'
            .'<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20260401<TRNAMT>10.00<MEMO>PIX</STMTTRN>'
            .'<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20260401<TRNAMT>10.00<MEMO>PIX</STMTTRN>'
            .'</BANKTRANLIST></OFX>';

        $result = (new OfxParser)->parse($ofx);

        $this->assertCount(2, $result['lines']);
        $this->assertNotNull($result['lines'][0]->externalId);
        $this->assertNotNull($result['lines'][1]->externalId);
        $this->assertNotSame($result['lines'][0]->externalId, $result['lines'][1]->externalId);
    }

    public function test_invalid_ofx_throws_clear_error(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('OFX');

        (new OfxParser)->parse('isso não é um ofx');
    }
}
