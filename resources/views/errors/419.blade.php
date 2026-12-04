@include('errors._page', [
    'code' => '419', 'tone' => 'amber', 'title' => 'Sessão expirada', 'text' => 'Por segurança, a página ficou parada tempo demais. Volte, recarregue e envie de novo.',
    'href' => auth()->check() ? route('charges.index') : url('/'), 'action' => auth()->check() ? 'Voltar às cobranças' : 'Voltar ao início',
])
