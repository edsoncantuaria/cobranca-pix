<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>Nulva · Cobrança Pix com QR e conferência para MEI e autônomo</title>
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:url" content="{{ url('/') }}">
</head>
<body class="overflow-x-hidden">
@include('partials.toast')
@php
    $testCount = 92;
    $assertCount = 357;
    $e2eCount = 5;
    $month = now()->translatedFormat('F');
@endphp
<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-sm focus:bg-card focus:px-4 focus:py-2 focus:font-semibold">Pular para o conteúdo</a>

<header class="mx-auto flex max-w-6xl items-center justify-between px-5 py-5">
    <a href="{{ route('landing') }}" class="flex items-center gap-2.5" aria-label="Nulva, página inicial">
        <img src="/brand/mark-light.svg" alt="" class="size-9" width="36" height="36">
        <span class="font-display text-xl font-bold tracking-tight">Nulva</span>
    </a>
    <nav class="flex items-center gap-2" aria-label="Acesso">
        <a href="#como" class="hidden rounded-sm px-3 py-2 text-sm font-semibold hover:bg-muted sm:inline-flex">Como funciona</a>
        <a href="{{ route('login') }}" class="rounded-sm px-3 py-2 text-sm font-semibold hover:bg-muted">Entrar</a>
        <a href="{{ route('register') }}" class="btn btn-primary h-10">Criar conta</a>
    </nav>
</header>

<main id="conteudo">
    {{-- HERO --}}
    <section class="mx-auto grid max-w-6xl items-center gap-10 px-5 pb-16 pt-8 lg:grid-cols-[1.08fr_0.92fr] lg:pt-16" aria-labelledby="hero-t">
        <div class="reveal">
            <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Cobrança Pix para MEI e autônomo</p>
            <h1 id="hero-t" class="mt-4 text-[clamp(3rem,8vw,6.5rem)] font-bold leading-[0.98] tracking-[-0.04em]">
                Cobrou.<br>
                <span class="text-primary">Caiu na conta.</span>
            </h1>
            <p class="mt-7 max-w-lg text-xl leading-snug text-muted-foreground">Gere a cobrança, mostre o QR e confira se o valor que chegou é o valor que você pediu. Sem planilha, sem print de comprovante.</p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="btn btn-primary h-12 px-6 text-base">Criar cobrança grátis</a>
                <a href="https://edsondev.com.br" class="btn btn-outline h-12 px-6 text-base" rel="noopener">Falar com o Edson</a>
            </div>
            <p class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-muted-foreground">
                <span class="inline-flex items-center gap-2"><span class="font-bold text-success" aria-hidden="true">✓</span> {{ $testCount }} testes passando</span>
                <span class="inline-flex items-center gap-2"><span class="font-bold text-success" aria-hidden="true">✓</span> Demonstração local</span>
                <span class="inline-flex items-center gap-2"><span class="font-bold text-success" aria-hidden="true">✓</span> Nenhum dinheiro real se move</span>
            </p>
        </div>

        {{-- Assinatura v2: linha do mês — valor em count-up, barra que enche, checks que se desenham --}}
        <div class="reveal mx-auto w-full max-w-[26rem] lg:ml-auto lg:mr-0" style="--delay: 120ms">
            <article class="ficha p-6" id="hero-mes" aria-label="Recebido neste mês, simulação de demonstração">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Este mês · {{ $month }}</p>
                <p class="money mt-1 text-[clamp(2.5rem,5vw,3.25rem)] leading-none"><span class="counter" data-target="398000" data-money>R$ 3.980,00</span></p>
                <p class="mt-1 text-sm text-muted-foreground">Recebido em {{ $month }}, conferido cobrança a cobrança.</p>
                <div class="month-bar mt-4" id="hero-bar" data-fill style="--fill: 79.6%">
                    <div class="track" role="img" aria-label="Simulação: recebido em {{ $month }}, R$ 3.980,00 de R$ 5.000,00, 79,6 por cento da meta"><div class="fill"></div></div>
                    <div class="mt-2 flex flex-wrap justify-between gap-x-3 gap-y-1 text-xs text-muted-foreground">
                        <span><b class="font-bold text-foreground">R$ 3.980,00</b> de R$ 5.000,00</span>
                        <span><b class="font-bold text-foreground">79,6%</b> da meta</span>
                    </div>
                </div>
                <ul class="mt-5 grid gap-3.5 border-t border-border pt-4" aria-label="Pagamentos recentes, simulação">
                    @foreach ([
                        ['Patrícia Rocha', 'Consultoria financeira · hoje, 11:48', 'R$ 250,00'],
                        ['João Pereira', 'Manutenção mensal do site · hoje, 09:15', 'R$ 180,00'],
                        ['João Pereira', 'Manutenção mensal do site · 06/12, 14:32', 'R$ 180,00'],
                    ] as $pago)
                    <li class="hero-check flex items-center gap-3">
                        <svg class="draw-check" viewBox="0 0 26 26" aria-hidden="true"><circle cx="13" cy="13" r="12"/><path d="M8 13.5l3.2 3.2L18.5 9"/></svg>
                        <span class="min-w-0 flex-1"><b class="block text-[15px]">{{ $pago[0] }}</b><span class="block text-[13px] text-muted-foreground">{{ $pago[1] }}</span></span>
                        <span class="money whitespace-nowrap">{{ $pago[2] }}</span>
                    </li>
                    @endforeach
                </ul>
            </article>
            <p class="mt-3 text-center font-mono text-[11px] text-muted-foreground">Dados de demonstração. Nenhum dinheiro real.</p>
        </div>
    </section>

    {{-- PROBLEMA -> SOLUÇÃO --}}
    <section class="mx-auto max-w-6xl px-5 pb-20" aria-labelledby="prob-t">
        <div class="reveal max-w-2xl">
            <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">O problema</p>
            <h2 id="prob-t" class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Cobrar no Pix não deveria depender de memória e print.</h2>
        </div>
        <div class="mt-10 grid items-stretch gap-6 lg:grid-cols-2">
            <div class="reveal rounded-lg border border-border bg-muted p-6">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">O jeito de sempre</p>
                <ul class="mt-5 grid gap-3 text-[15px] text-muted-foreground">
                    <li class="flex gap-2.5"><span class="font-mono font-bold text-destructive" aria-hidden="true">×</span><s class="decoration-destructive decoration-2">Chave digitada de novo a cada cobrança, com risco de erro.</s></li>
                    <li class="flex gap-2.5"><span class="font-mono font-bold text-destructive" aria-hidden="true">×</span><s class="decoration-destructive decoration-2">Comprovante em imagem, conferido no olho.</s></li>
                    <li class="flex gap-2.5"><span class="font-mono font-bold text-destructive" aria-hidden="true">×</span><s class="decoration-destructive decoration-2">"Pagou quanto? Qual cobrança era?" vira conversa.</s></li>
                    <li class="flex gap-2.5"><span class="font-mono font-bold text-destructive" aria-hidden="true">×</span><s class="decoration-destructive decoration-2">Quem pagou e quem deve vive na memória.</s></li>
                </ul>
            </div>
            <div class="reveal ficha flex flex-col p-6" style="--delay: 100ms">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Com o Nulva · conferência QT-0141</p>
                <dl class="mt-5 grid gap-2.5 text-[15px]">
                    <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Esperado</dt><dd class="money">R$ 180,00</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Recebido</dt><dd class="money">R$ 180,00</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Diferença</dt><dd class="money text-success">R$ 0,00</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Pagador</dt><dd class="font-semibold">João Pereira</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Pago em</dt><dd class="font-semibold">06/12, 14:32</dd></div>
                </dl>
                <p class="mt-5 flex items-center gap-2.5 border-t border-border pt-4 text-sm font-bold text-success">
                    <svg class="draw-check not-hero" style="width:22px;height:22px" viewBox="0 0 26 26" aria-hidden="true"><circle cx="13" cy="13" r="12"/><path d="M8 13.5l3.2 3.2L18.5 9"/></svg>
                    Valor confere — recibo gerado sem ação manual.
                </p>
            </div>
        </div>
    </section>

    {{-- COMO FUNCIONA --}}
    <section id="como" class="border-y border-border bg-card" aria-labelledby="como-t">
        <div class="mx-auto max-w-6xl px-5 py-20">
            <div class="reveal">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Como funciona</p>
                <h2 id="como-t" class="mt-3 max-w-2xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Três passos. Uma cobrança por vez.</h2>
            </div>
            <div class="mt-10 grid gap-4 md:grid-cols-3">
                @foreach ([
                    ['01', 'Crie', 'Valor, nome e vencimento. A prévia do pagador se monta ao vivo antes de você salvar.'],
                    ['02', 'Envie o QR', 'QR grande, código copia-e-cola e um link público que abre no celular do pagador.'],
                    ['03', 'Confira o valor', 'O aviso é comparado à cobrança. Valor diferente fica pendente até você decidir.'],
                ] as $i => [$num, $titulo, $texto])
                <article class="reveal ficha p-6" style="--delay: {{ ($i % 3) * 100 }}ms">
                    <span class="grid size-10 place-items-center rounded-full bg-success-soft font-mono text-sm font-bold text-success" aria-hidden="true">{{ $num }}</span>
                    <h3 class="mt-4 text-xl font-bold tracking-tight">{{ $titulo }}</h3>
                    <p class="mt-2 text-[15px] text-muted-foreground">{{ $texto }}</p>
                </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- RECURSOS COM PROVA --}}
    <section class="mx-auto max-w-6xl px-5 py-20" aria-labelledby="rec-t">
        <div class="reveal">
            <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Recursos com prova</p>
            <h2 id="rec-t" class="mt-3 max-w-2xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl">O que você pode verificar no código e nos testes.</h2>
        </div>
        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['t' => 'BR Code com CRC16', 'd' => 'Payload EMV gerado no servidor; CRC16 conferido por teste de vetor e de adulteração.', 'p' => 'PixBrCodeTest'],
                ['t' => 'Webhook assinado', 'd' => 'HMAC-SHA256 com carimbo de tempo e tolerância de 5 min. Rejeita assinatura ruim, token desconhecido e replay.', 'p' => 'WebhookTest'],
                ['t' => 'Valor divergente não some', 'd' => 'Pagamento com valor diferente fica pendente na Conferência até você aceitar. Nada vira "pago" sozinho.', 'p' => 'WebhookTest'],
                ['t' => 'Importação de extrato', 'd' => 'OFX/CSV com prévia, sugestão de casamento e confirmação antes de aplicar. Nada marca pago sem você ver.', 'p' => 'StatementImportTest'],
                ['t' => 'Idempotência real', 'd' => 'Mesmo event_id ou mesmo lançamento do extrato não duplica efeito. Reimportar é seguro.', 'p' => 'WebhookTest / StatementImportTest'],
                ['t' => 'Recibo e exportação', 'd' => 'Recibo HTML/PDF para cobrança paga e CSV dos recebidos por período, com fórmula de planilha neutralizada.', 'p' => 'AccountAndExportTest'],
            ] as $i => $f)
            <article class="reveal rounded-lg border border-border bg-card p-5" style="--delay: {{ ($i % 3) * 80 }}ms; box-shadow: var(--shadow-card)">
                <h3 class="text-lg font-bold tracking-tight">{{ $f['t'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ $f['d'] }}</p>
                <p class="mt-4 font-mono text-[11px] uppercase tracking-wider text-muted-foreground">Prova: {{ $f['p'] }}</p>
            </article>
            @endforeach
        </div>
    </section>

    {{-- DEMONSTRAÇÃO / NÚMEROS REAIS --}}
    <section class="border-y border-border bg-card/60" aria-labelledby="num-t">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 py-16 lg:grid-cols-[1fr_1fr] lg:items-center">
            <div class="reveal">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Demonstração honesta</p>
                <h2 id="num-t" class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Veja funcionando. Sem fingir que é banco.</h2>
                <p class="mt-4 max-w-lg text-muted-foreground">O Nulva é uma demonstração local: a chave Pix é fictícia e o "pagamento" é simulado. O valor está no fluxo conferível — QR, conferência, extrato, recibo — não em prometer integração que não existe.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn btn-primary h-11 px-5">Abrir a demo</a>
                    <a href="{{ route('login') }}" class="btn btn-outline h-11 px-5">Já tenho conta</a>
                </div>
            </div>
            <div class="reveal grid grid-cols-2 gap-4" style="--delay: 100ms" aria-label="Números verificados no repositório">
                <div class="rounded-lg border border-border bg-card p-5" style="box-shadow: var(--shadow-card)">
                    <p class="money text-4xl"><span class="counter" data-target="{{ $testCount }}">{{ $testCount }}</span></p>
                    <p class="mt-1 text-sm text-muted-foreground">testes PHPUnit passando</p>
                </div>
                <div class="rounded-lg border border-border bg-card p-5" style="box-shadow: var(--shadow-card)">
                    <p class="money text-4xl"><span class="counter" data-target="{{ $assertCount }}">{{ $assertCount }}</span></p>
                    <p class="mt-1 text-sm text-muted-foreground">asserções automatizadas</p>
                </div>
                <div class="rounded-lg border border-border bg-card p-5" style="box-shadow: var(--shadow-card)">
                    <p class="money text-4xl"><span class="counter" data-target="{{ $e2eCount }}">{{ $e2eCount }}</span></p>
                    <p class="mt-1 text-sm text-muted-foreground">fluxos e2e (desktop + mobile)</p>
                </div>
                <div class="rounded-lg border border-border bg-card p-5" style="box-shadow: var(--shadow-card)">
                    <p class="money text-4xl">0</p>
                    <p class="mt-1 text-sm text-muted-foreground">bibliotecas de animação</p>
                </div>
            </div>
        </div>
    </section>

    {{-- O QUE NÃO FAZ / PLANOS / FAQ --}}
    <section class="mx-auto max-w-6xl px-5 py-20" aria-labelledby="nao-t">
        <div class="grid gap-10 lg:grid-cols-2">
            <div class="reveal">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Limites claros</p>
                <h2 id="nao-t" class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">O que o Nulva não faz.</h2>
                <ul class="mt-6 grid gap-3 text-[15px] text-muted-foreground">
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não recebe dinheiro de verdade nem fala com PSP/banco.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não é Open Finance e não baixa extrato sozinho.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não é caixa/PDV, não controla estoque, não emite nota fiscal.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não envia régua automática de cobrança nem faz recorrência.</li>
                </ul>
            </div>
            <div class="reveal rounded-lg border border-border bg-card p-6" id="planos" style="--delay: 100ms; box-shadow: var(--shadow-card)">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Como contratar / piloto</p>
                <h3 class="mt-3 text-2xl font-bold tracking-tight">Demonstração aberta. Piloto sob medida.</h3>
                <p class="mt-3 text-muted-foreground">O código está publicado para avaliação local. Para usar com integração real (PSP/banco, chave Pix própria, regras do seu negócio), o trabalho é feito sob encomenda.</p>
                <ul class="mt-5 grid gap-2 text-sm">
                    <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">+</span><span>Demo local: grátis, você roda na sua máquina.</span></li>
                    <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">+</span><span>Piloto/integração: escopo e preço definidos em conversa (sem tabela inventada).</span></li>
                </ul>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="https://edsondev.com.br" class="btn btn-primary h-11 px-5" rel="noopener">Falar com o Edson</a>
                    <a href="{{ route('register') }}" class="btn btn-outline h-11 px-5">Testar a demo</a>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-5 pb-20" aria-labelledby="faq-t">
        <div class="reveal grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
            <h2 id="faq-t" class="text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Perguntas antes de testar.</h2>
            <div class="border-t border-border">
                @foreach([
                    ['q' => 'O Nulva recebe o dinheiro por mim?', 'a' => 'Não. O Pix cairia direto na sua conta. O Nulva gera a ficha com QR e copia-e-cola e confere o aviso de pagamento contra a cobrança. Nesta demo a chave é fictícia.'],
                    ['q' => 'De onde vem o aviso de que o cliente pagou?', 'a' => 'De um webhook assinado (HMAC-SHA256) que seu banco ou PSP envia, ou da importação de um extrato OFX/CSV. Na demonstração você também pode simular pelo botão.'],
                    ['q' => 'E se o cliente pagar um valor diferente?', 'a' => 'A cobrança não vira paga sozinha. O aviso fica na Conferência como "valor diferente" e você decide se aceita.'],
                    ['q' => 'Posso usar com dinheiro de verdade?', 'a' => 'Ainda não nesta versão de demonstração. A chave Pix da demo é fictícia e não há integração com PSP. Para uso real, fale sobre um piloto.'],
                    ['q' => 'Meus dados ficam onde?', 'a' => 'Na sua instalação local (SQLite). O extrato importado é lido para montar a prévia e não é guardado. Não há telemetria.'],
                ] as $item)
                <details class="group border-b border-border py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold">{{ $item['q'] }}<span class="font-mono text-xl text-muted-foreground transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-2 max-w-2xl text-muted-foreground">{{ $item['a'] }}</p>
                </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA FINAL: painel verde profundo --}}
    <section class="mx-auto max-w-6xl px-5 pb-20">
        <div class="on-green reveal rounded-lg p-8 sm:p-11" style="background: var(--q-primary); color: #FFFFFF; box-shadow: var(--shadow-card-lg)">
            <div class="flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center">
                <div>
                    <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-white/80">Pronto para testar</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight">Uma cobrança. Um QR. Uma resposta clara.</h2>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="cta-branco btn h-12 px-6 text-base">Criar cobrança grátis</a>
                    <a href="https://edsondev.com.br" class="cta-outline btn h-12 px-6 text-base" rel="noopener">Falar com o Edson</a>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="mx-auto flex max-w-6xl flex-col gap-4 px-5 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
    <p>Copyright {{ date('Y') }} <a class="underline underline-offset-4 hover:text-foreground" href="https://edsondev.com.br" rel="noopener">Edson Cantuária</a>. Nulva é demonstração open source (MIT).</p>
    <nav class="flex flex-wrap gap-4" aria-label="Rodapé">
        <a class="underline underline-offset-4 hover:text-foreground" href="{{ route('register') }}">Criar conta</a>
        <a class="underline underline-offset-4 hover:text-foreground" href="{{ route('login') }}">Entrar</a>
        <a class="underline underline-offset-4 hover:text-foreground" href="https://github.com/edsoncantuaria/cobranca-pix">Código no GitHub</a>
    </nav>
</footer>

<style>
/* CTA final em painel verde: botões próprios do painel */
.cta-branco { background: #FFFFFF; color: var(--q-primary); }
.cta-branco:hover { background: var(--q-success-soft); }
.cta-outline { background: transparent; border: 1.5px solid rgba(255, 255, 255, 0.5); color: #FFFFFF; }
.cta-outline:hover { background: rgba(255, 255, 255, 0.12); border-color: #FFFFFF; }
.on-green :focus-visible { outline-color: #FFFFFF; }

/* foco coerente com o verde */
a:focus-visible, button:focus-visible, summary:focus-visible { outline: 2px solid var(--q-primary); outline-offset: 3px; }

@media (prefers-reduced-motion: reduce) {
    .reveal, .month-bar .fill, .draw-check path, .cta-branco, .cta-outline { transition: none !important; }
}
</style>

<script>
(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Entrada ao rolar (uma vez)
    const reveals = document.querySelectorAll('.reveal');
    if (reduce || !('IntersectionObserver' in window)) {
        reveals.forEach(el => el.classList.add('is-visible'));
    } else {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); } });
        }, { threshold: 0.15 });
        reveals.forEach(el => io.observe(el));
    }

    // Contadores: inteiros e valores em R$
    const brl = (cents) => (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    const counters = document.querySelectorAll('.counter[data-target]');
    const animateCount = (el) => {
        const target = parseInt(el.dataset.target, 10) || 0;
        const money = el.hasAttribute('data-money');
        const render = (v) => { el.textContent = money ? brl(v) : String(v); };
        if (reduce) { render(target); return; }
        const t0 = performance.now();
        const dur = 1000;
        const step = (now) => {
            const p = Math.min((now - t0) / dur, 1);
            render(Math.round(target * (1 - Math.pow(1 - p, 3))));
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };
    if (reduce || !('IntersectionObserver' in window)) {
        counters.forEach(animateCount);
    } else {
        const cio = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) { animateCount(e.target); cio.unobserve(e.target); } });
        }, { threshold: 0.4 });
        counters.forEach(el => cio.observe(el));
    }

    // Barra do mês que enche (assinatura v2)
    const bar = document.getElementById('hero-bar');
    if (bar) {
        if (reduce || !('IntersectionObserver' in window)) {
            bar.classList.add('is-filled');
        } else {
            const bio = new IntersectionObserver((entries) => {
                entries.forEach(e => { if (e.isIntersecting) { bar.classList.add('is-filled'); bio.disconnect(); } });
            }, { threshold: 0.4 });
            bio.observe(bar);
        }
    }

    // Checks do hero se desenham um a um; os outros, ao entrar na tela
    const heroChecks = Array.from(document.querySelectorAll('.hero-check .draw-check'));
    const done = (c) => c.classList.add('is-done');
    if (heroChecks.length) {
        if (reduce || !('IntersectionObserver' in window)) {
            heroChecks.forEach(done);
        } else {
            const hio = new IntersectionObserver((entries) => {
                entries.forEach(e => {
                    if (!e.isIntersecting) return;
                    hio.disconnect();
                    heroChecks.forEach((c, i) => { setTimeout(() => done(c), 350 + i * 550); });
                });
            }, { threshold: 0.3 });
            hio.observe(document.getElementById('hero-mes') ?? heroChecks[0]);
        }
    }
    document.querySelectorAll('.draw-check.not-hero').forEach((c) => {
        if (reduce || !('IntersectionObserver' in window)) { done(c); return; }
        const o = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) { done(c); o.disconnect(); } });
        }, { threshold: 0.5 });
        o.observe(c);
    });
})();
</script>
</body>
</html>
