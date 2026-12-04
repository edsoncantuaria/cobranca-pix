@include('errors._page', [
    'code' => '500', 'tone' => 'danger', 'title' => 'Algo saiu do trilho', 'text' => 'Não foi possível processar o pedido agora. Já registramos o erro; tente de novo em instantes.',
    'href' => url('/'), 'action' => 'Voltar ao início', 'retry' => true,
])
