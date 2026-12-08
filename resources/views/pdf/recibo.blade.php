<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>{{ $receiptTitle }}</title>
<style>
    @page { margin: 28px; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #1A1D21; font-size: 11px; }
    .box { border: 1px solid #E7E5DC; border-radius: 8px; }
    .topo { padding: 12px 16px; border-bottom: 1px solid #E7E5DC; }
    .titulo { color: #0E6B3C; font-weight: bold; letter-spacing: 1px; font-size: 10px; }
    .topo span { float: right; color: #5A6472; font-weight: normal; }
    .valor-l { text-align: center; margin-top: 22px; font-size: 9px; letter-spacing: 1px; color: #5A6472; }
    .valor { text-align: center; font-size: 34px; font-weight: bold; margin: 4px 0 6px; }
    .quitado { text-align: center; color: #0E6B3C; font-size: 13px; font-weight: bold; letter-spacing: 2px; border: 1.5px solid #0E6B3C; border-radius: 6px; width: 165px; margin: 10px auto 18px; padding: 8px 0; background: #E6F4EB; }
    table { width: 100%; border-collapse: collapse; margin: 14px 0 6px; }
    td { padding: 5px 16px; vertical-align: top; border-top: 1px solid #F1EFE8; }
    tr:first-child td { border-top: 0; }
    td.l { color: #5A6472; width: 40%; }
    td.r { text-align: right; font-weight: bold; }
    .tx { font-family: 'DejaVu Sans Mono', monospace; font-size: 8px; word-break: break-all; }
    .nota { border-top: 1px solid #E7E5DC; padding: 10px 16px; font-size: 8px; color: #5A6472; }
</style>
</head>
<body>
<div class="box">
    <div class="topo"><span class="titulo">RECIBO DE PAGAMENTO</span> <span>{{ $charge->code() }} · {{ strtolower($receiptSubtitle) }}</span></div>
    <div class="valor-l">VALOR RECEBIDO</div>
    <div class="valor">{{ \App\Support\Money::format((int) $receiptAmountCents) }}</div>
    <div class="quitado">{{ $receiptStamp }}</div>
    <table>
        <tr><td class="l">Recebedor</td><td class="r">{{ $charge->user->merchant_name }}</td></tr>
        <tr><td class="l">Pagador</td><td class="r">{{ $charge->payer_name }}</td></tr>
        <tr><td class="l">Referente a</td><td class="r" style="font-weight:normal">{{ $receiptDetail }}</td></tr>
        <tr><td class="l">{{ $receiptExpectedLabel }}</td><td class="r" style="font-weight:normal">{{ \App\Support\Money::format((int) $receiptExpectedCents) }}</td></tr>
        @if ($receiptRemainingCents > 0)
            <tr><td class="l">Saldo restante da cobrança</td><td class="r">{{ \App\Support\Money::format((int) $receiptRemainingCents) }}</td></tr>
        @endif
        <tr><td class="l">Pago em</td><td class="r" style="font-weight:normal">{{ $receiptPaidAt?->format('d/m/Y H:i') }}</td></tr>
        <tr><td class="l">Identificador (txid)</td><td class="r tx" style="font-weight:normal">{{ $receiptTxid }}</td></tr>
    </table>
    <div class="nota">Recibo de demonstração. Nenhum dinheiro real foi movimentado e este documento não tem valor fiscal.</div>
</div>
</body>
</html>
