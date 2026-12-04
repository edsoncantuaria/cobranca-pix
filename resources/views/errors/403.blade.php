@include('errors._page', [
    'code' => '403', 'tone' => 'amber', 'title' => 'Acesso não permitido', 'text' => 'Você não tem permissão para ver esta página.',
    'href' => auth()->check() ? route('charges.index') : url('/'), 'action' => auth()->check() ? 'Voltar às cobranças' : 'Voltar ao início',
])
