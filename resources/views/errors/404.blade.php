@include('errors._page', [
    'code' => '404', 'tone' => 'amber', 'title' => 'Ficha não encontrada', 'text' => 'O código desta cobrança não existe, o link está incompleto ou a ficha foi removida.',
    'href' => auth()->check() ? route('charges.index') : url('/'), 'action' => auth()->check() ? 'Voltar às cobranças' : 'Voltar ao início',
])
