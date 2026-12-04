<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Recibo {{ $charge->code() }}</title>
<style>
    @page { margin: 28px; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #0A1628; font-size: 11px; }
    .band { background: #0F7A4A; color: #fff; padding: 9px 14px; font-weight: bold; letter-spacing: 1px; font-size: 10px; }
    .band span { float: right; }
    .box { border: 1px solid #D8D4C6; }
    .valor-l { text-align: center; margin-top: 22px; font-size: 9px; letter-spacing: 1px; color: #4A5568; }
    .valor { text-align: center; font-size: 34px; font-weight: bold; margin: 4px 0 6px; }
    .stamp { text-align: center; color: #0F7A4A; font-size: 16px; font-weight: bold; letter-spacing: 3px; border: 2px solid #0F7A4A; width: 120px; margin: 10px auto 18px; padding: 8px 0; }
    .picote { border-top: 1px dashed #B9B4A4; margin: 0; }
    table { width: 100%; border-collapse: collapse; margin: 14px 0 6px; }
    td { padding: 5px 14px; vertical-align: top; }
    td.l { color: #4A5568; width: 40%; }
    td.r { text-align: right; font-weight: bold; }
    .tx { font-family: 'DejaVu Sans Mono', monospace; font-size: 8px; word-break: break-all; }
    .nota { border-top: 1px dashed #B9B4A4; padding: 10px 14px; font-size: 8px; color: #4A5568; }
</style>
</head>
<body>
<div class="box">
    <div class="band">RECIBO DE PAGAMENTO <span>{{ $charge->code() }}</span></div>
    <div class="valor-l">VALOR RECEBIDO</div>
    <div class="valor">{{ \App\Support\Money::format((int) $charge->paid_amount_cents) }}</div>
    <div class="stamp">QUITADO</div>
    <div class="picote"></div>
    <table>
        <tr><td class="l">Recebedor</td><td class="r">{{ $charge->user->merchant_name }}</td></tr>
        <tr><td class="l">Pagador</td><td class="r">{{ $charge->payer_name }}</td></tr>
        <tr><td class="l">Referente a</td><td class="r" style="font-weight:normal">{{ $charge->description }}</td></tr>
        <tr><td class="l">Valor da cobrança</td><td class="r" style="font-weight:normal">{{ $charge->amount() }}</td></tr>
        <tr><td class="l">Pago em</td><td class="r" style="font-weight:normal">{{ $charge->paid_at->format('d/m/Y H:i') }}</td></tr>
        <tr><td class="l">Identificador (txid)</td><td class="r tx" style="font-weight:normal">{{ $charge->txid }}</td></tr>
    </table>
    <div class="nota">Recibo de demonstração. Nenhum dinheiro real foi movimentado e este documento não tem valor fiscal.</div>
</div>
</body>
</html>
