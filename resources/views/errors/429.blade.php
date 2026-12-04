@include('errors._page', [
    'code' => '429', 'tone' => 'amber', 'title' => 'Calma, muitas tentativas', 'text' => 'Recebemos pedidos demais em pouco tempo. Aguarde um minuto e tente de novo.',
    'href' => auth()->check() ? route('charges.index') : url('/'), 'action' => auth()->check() ? 'Voltar às cobranças' : 'Voltar ao início',
])
