<?php

return [
    'version' => '0.3.0',

    // Demonstração: o QR usa SEMPRE esta chave fictícia, nunca uma chave Pix real.
    'pix_key' => 'quita-demo-fixture-0000',

    // Liga o endpoint POST /demo/pago e o botão "Simular pagamento".
    'demo' => (bool) env('QUITA_DEMO', true),

    // Token exigido por POST /demo/pago. Vazio = endpoint desligado.
    'demo_token' => env('QUITA_DEMO_TOKEN'),

    // Janela de tolerância (segundos) para o carimbo de tempo do webhook assinado.
    'webhook_tolerance' => 300,
];
