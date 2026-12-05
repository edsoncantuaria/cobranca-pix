<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>Quita · Cobrança Pix com QR e conferência para MEI e autônomo</title>
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:url" content="{{ url('/') }}">
</head>
<body class="overflow-x-hidden">
@include('partials.toast')
@php
    $fixture = trim(file_get_contents(base_path('fixtures/pix-payload-demo.txt')));
    $testCount = 92;
    $assertCount = 357;
    $e2eCount = 5;
@endphp
<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-card focus:px-4 focus:py-2 focus:font-semibold">Pular para o conteúdo</a>

<header class="mx-auto flex max-w-6xl items-center justify-between px-5 py-5">
    <a href="{{ route('landing') }}" class="flex items-center gap-2.5" aria-label="Quita, página inicial">
        <img src="/brand/mark-light.svg" alt="" class="size-9" width="36" height="36">
        <span class="text-xl font-bold tracking-tight">Quita</span>
    </a>
    <nav class="flex items-center gap-2" aria-label="Acesso">
        <a href="#como" class="hidden rounded-md px-3 py-2 text-sm font-semibold hover:bg-muted sm:inline-flex">Como funciona</a>
        <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-sm font-semibold hover:bg-muted">Entrar</a>
        <a href="{{ route('register') }}" class="btn btn-primary h-10">Criar conta</a>
    </nav>
</header>

<main id="conteudo">
    {{-- HERO --}}
    <section class="mx-auto grid max-w-6xl items-center gap-10 px-5 pb-16 pt-8 lg:grid-cols-[1.1fr_0.9fr] lg:pt-16" aria-labelledby="hero-t">
        <div class="reveal">
            <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Cobrança Pix para MEI e autônomo</p>
            <h1 id="hero-t" class="mt-4 text-[clamp(3.2rem,10vw,8rem)] font-extrabold leading-[0.92] tracking-[-0.045em]">
                Cobrou.<br>
                <span class="relative inline-block">Quitou.<span class="absolute -bottom-1 left-0 -z-10 h-[0.28em] w-full bg-amber" aria-hidden="true"></span></span>
            </h1>
            <p class="mt-8 max-w-lg text-xl leading-snug text-muted-foreground">Gere a cobrança, mostre o QR e confira se o valor que chegou é o valor que você pediu. Sem planilha, sem print de comprovante.</p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="btn btn-primary h-12 px-6 text-base">Criar cobrança grátis</a>
                <a href="https://edsondev.com.br" class="btn h-12 px-6 text-base" rel="noopener">Falar com o Edson</a>
            </div>
            <p class="mt-4 text-sm text-muted-foreground">Demonstração local. Nenhum dinheiro real se move.</p>
        </div>

        {{-- Assinatura: ficha que recebe o carimbo QUITADO --}}
        <div class="reveal mx-auto w-full max-w-[22rem] lg:mr-0" style="--delay: 120ms">
            <div class="ficha shadow-[10px_10px_0_0_var(--q-foreground)]" id="hero-ficha" aria-label="Exemplo de ficha de cobrança sendo quitada">
                <div class="ficha-band ficha-band-open" id="hero-band">
                    <span id="hero-band-text">Aguardando pagamento</span>
                    <span class="font-mono">QT-0148</span>
                </div>
                <div class="px-6 pb-4 pt-5">
                    <p class="font-mono text-[11px] uppercase tracking-wider text-muted-foreground">Valor a pagar</p>
                    <p class="money text-5xl sm:text-6xl">R$ 25,00</p>
                    <p class="mt-1 text-muted-foreground">Consultoria de 1 hora</p>
                </div>
                <div class="picote"></div>
                <div class="relative grid place-items-center p-6">
                    <div class="w-44 sm:w-48" aria-hidden="true">{!! \App\Support\PixBrCode::toSvg($fixture) !!}</div>
                    <div id="hero-stamp" class="stamp stamp-hero absolute size-28 rotate-[-12deg] text-base" role="img" aria-label="Quitado">Quitado</div>
                </div>
                <div class="border-t border-border px-6 py-4">
                    <p class="font-mono text-[11px] uppercase tracking-wider text-muted-foreground">Conferência</p>
                    <ul class="mt-2 space-y-1 text-sm" id="hero-checks" aria-label="Etapas da conferência">
                        <li class="hero-check" data-step="1"><span class="hero-check-dot" aria-hidden="true"></span><span>QR gerado com valor e nome</span></li>
                        <li class="hero-check" data-step="2"><span class="hero-check-dot" aria-hidden="true"></span><span>Aviso de pagamento recebido</span></li>
                        <li class="hero-check" data-step="3"><span class="hero-check-dot" aria-hidden="true"></span><span>Valor confere: R$ 25,00</span></li>
                    </ul>
                </div>
            </div>
            <p class="mt-3 text-center font-mono text-[11px] text-muted-foreground">Simulação da ficha. Nenhum dinheiro real.</p>
        </div>
    </section>

    {{-- PROBLEMA -> SOLUÇÃO --}}
    <section class="mx-auto max-w-6xl px-5 pb-20" aria-labelledby="prob-t">
        <div class="reveal max-w-2xl">
            <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">O problema</p>
            <h2 id="prob-t" class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Cobrar no Pix não deveria depender de memória e print.</h2>
        </div>
        <div class="mt-10 grid items-stretch gap-6 lg:grid-cols-2">
            <div class="reveal rounded-md border border-dashed border-input bg-muted p-6">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">O jeito de sempre</p>
                <ul class="mt-5 space-y-3 text-[15px] text-muted-foreground">
                    <li class="flex gap-3"><span class="font-mono text-danger" aria-hidden="true">×</span>Chave digitada de novo a cada cobrança, com risco de erro.</li>
                    <li class="flex gap-3"><span class="font-mono text-danger" aria-hidden="true">×</span>Comprovante em imagem, conferido no olho.</li>
                    <li class="flex gap-3"><span class="font-mono text-danger" aria-hidden="true">×</span>"Pagou quanto? Qual cobrança era?" vira conversa.</li>
                    <li class="flex gap-3"><span class="font-mono text-danger" aria-hidden="true">×</span>Quem pagou e quem deve vive na memória.</li>
                </ul>
            </div>
            <div class="reveal ficha flex flex-col" style="--delay: 100ms">
                <div class="ficha-band ficha-band-paid"><span>Com o Quita</span><span class="font-mono">QT-0042</span></div>
                <div class="flex-1 p-6">
                    <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Uma ficha por cobrança</p>
                    <ul class="mt-5 space-y-3 text-[15px]">
                        <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">01</span><span>QR e copia-e-cola prontos, com valor certo e nome de quem recebe.</span></li>
                        <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">02</span><span>Link público para o cliente pagar sem pedir chave.</span></li>
                        <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">03</span><span>Aviso conferido contra a cobrança: casou, valor diferente ou sem cobrança.</span></li>
                        <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">04</span><span>Pagou, vira recibo em PDF com carimbo.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- COMO FUNCIONA --}}
    <section id="como" class="border-y border-border bg-card/50" aria-labelledby="como-t">
        <div class="mx-auto max-w-6xl px-5 py-20">
            <div class="reveal">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Como funciona</p>
                <h2 id="como-t" class="mt-3 max-w-2xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Três passos. Uma ficha por cobrança.</h2>
            </div>
            <div class="mt-10 grid gap-6 md:grid-cols-3">
                <article class="reveal ficha" style="--delay: 0ms">
                    <div class="ficha-band ficha-band-open"><span>1 · Gera</span><span class="font-mono">~10 s</span></div>
                    <div class="p-6">
                        <p class="text-2xl font-bold tracking-tight">Valor, nome e vencimento.</p>
                        <p class="mt-3 text-muted-foreground">Preencha os campos e veja a ficha do pagador se montar ao vivo antes de salvar.</p>
                    </div>
                </article>
                <article class="reveal ficha" style="--delay: 100ms">
                    <div class="ficha-band ficha-band-open"><span>2 · Cobra</span><span class="font-mono">QR + link</span></div>
                    <div class="p-6">
                        <p class="text-2xl font-bold tracking-tight">O pagador escaneia ou copia.</p>
                        <p class="mt-3 text-muted-foreground">QR grande, código copia-e-cola (BR Code EMV) e um link público que abre no celular.</p>
                    </div>
                </article>
                <article class="reveal ficha" style="--delay: 200ms">
                    <div class="ficha-band ficha-band-paid"><span>3 · Confere</span><span class="font-mono">casou?</span></div>
                    <div class="p-6">
                        <p class="text-2xl font-bold tracking-tight">Valor certo, ou aviso de diferença.</p>
                        <p class="mt-3 text-muted-foreground">O aviso é comparado à cobrança. Valor diferente fica pendente até você decidir.</p>
                    </div>
                </article>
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
            <article class="reveal rounded-md border border-border bg-card p-5" style="--delay: {{ ($i % 3) * 80 }}ms">
                <h3 class="text-lg font-bold tracking-tight">{{ $f['t'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ $f['d'] }}</p>
                <p class="mt-4 font-mono text-[11px] uppercase tracking-wider text-muted-foreground">Prova: {{ $f['p'] }}</p>
            </article>
            @endforeach
        </div>
    </section>

    {{-- DEMONSTRAÇÃO / NÚMEROS REAIS --}}
    <section class="border-y border-border bg-muted/40" aria-labelledby="num-t">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 py-16 lg:grid-cols-[1fr_1fr] lg:items-center">
            <div class="reveal">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Demonstração honesta</p>
                <h2 id="num-t" class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Veja funcionando. Sem fingir que é banco.</h2>
                <p class="mt-4 max-w-lg text-muted-foreground">O Quita é uma demonstração local: a chave Pix é fictícia e o "pagamento" é simulado. O valor está no fluxo conferível — QR, conferência, extrato, recibo — não em prometer integração que não existe.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn btn-primary h-11 px-5">Abrir a demo</a>
                    <a href="{{ route('login') }}" class="btn h-11 px-5">Já tenho conta</a>
                </div>
            </div>
            <div class="reveal grid grid-cols-2 gap-4" style="--delay: 100ms" aria-label="Números verificados no repositório">
                <div class="rounded-md border border-border bg-card p-5">
                    <p class="font-mono text-4xl font-bold tracking-tight"><span class="counter" data-target="{{ $testCount }}">0</span></p>
                    <p class="mt-1 text-sm text-muted-foreground">testes PHPUnit passando</p>
                </div>
                <div class="rounded-md border border-border bg-card p-5">
                    <p class="font-mono text-4xl font-bold tracking-tight"><span class="counter" data-target="{{ $assertCount }}">0</span></p>
                    <p class="mt-1 text-sm text-muted-foreground">asserções automatizadas</p>
                </div>
                <div class="rounded-md border border-border bg-card p-5">
                    <p class="font-mono text-4xl font-bold tracking-tight"><span class="counter" data-target="{{ $e2eCount }}">0</span></p>
                    <p class="mt-1 text-sm text-muted-foreground">fluxos e2e (desktop + mobile)</p>
                </div>
                <div class="rounded-md border border-border bg-card p-5">
                    <p class="font-mono text-4xl font-bold tracking-tight">0</p>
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
                <h2 id="nao-t" class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">O que o Quita não faz.</h2>
                <ul class="mt-6 space-y-3 text-[15px] text-muted-foreground">
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não recebe dinheiro de verdade nem fala com PSP/banco.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não é Open Finance e não baixa extrato sozinho.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não é caixa/PDV, não controla estoque, não emite nota fiscal.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não envia régua automática de cobrança nem faz recorrência.</li>
                </ul>
            </div>
            <div class="reveal rounded-md border border-border bg-card p-6" id="planos" style="--delay: 100ms">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Como contratar / piloto</p>
                <h3 class="mt-3 text-2xl font-bold tracking-tight">Demonstração aberta. Piloto sob medida.</h3>
                <p class="mt-3 text-muted-foreground">O código está publicado para avaliação local. Para usar com integração real (PSP/banco, chave Pix própria, regras do seu negócio), o trabalho é feito sob encomenda.</p>
                <ul class="mt-5 space-y-2 text-sm">
                    <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">+</span><span>Demo local: grátis, você roda na sua máquina.</span></li>
                    <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">+</span><span>Piloto/integração: escopo e preço definidos em conversa (sem tabela inventada).</span></li>
                </ul>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="https://edsondev.com.br" class="btn btn-primary h-11 px-5" rel="noopener">Falar com o Edson</a>
                    <a href="{{ route('register') }}" class="btn h-11 px-5">Testar a demo</a>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-5 pb-20" aria-labelledby="faq-t">
        <div class="reveal grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
            <h2 id="faq-t" class="text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Perguntas antes de testar.</h2>
            <div class="border-t border-border">
                @foreach([
                    ['q' => 'O Quita recebe o dinheiro por mim?', 'a' => 'Não. O Pix cairia direto na sua conta. O Quita gera a ficha com QR e copia-e-cola e confere o aviso de pagamento contra a cobrança. Nesta demo a chave é fictícia.'],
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

    <section class="border-t border-border" style="background: var(--q-foreground); color: var(--q-background);">
        <div class="reveal mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-5 py-14 sm:flex-row sm:items-center">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em]" style="color: color-mix(in srgb, var(--q-background) 70%, transparent);">Pronto para testar</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight">Uma cobrança. Um QR. Uma resposta clara.</h2>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn h-12 px-6 text-base font-semibold hover:opacity-90" style="background: var(--q-amber); color: var(--q-amber-foreground);">Criar cobrança grátis</a>
                <a href="https://edsondev.com.br" class="btn h-12 px-6 text-base hover:opacity-90" style="border: 1px solid color-mix(in srgb, var(--q-background) 30%, transparent); color: var(--q-background); background: transparent;" rel="noopener">Falar com o Edson</a>
            </div>
        </div>
    </section>
</main>

<footer class="mx-auto flex max-w-6xl flex-col gap-4 px-5 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
    <p>© {{ date('Y') }} <a class="underline underline-offset-4 hover:text-foreground" href="https://edsondev.com.br" rel="noopener">Edson Cantuária</a>. Quita é demonstração open source (MIT).</p>
    <nav class="flex flex-wrap gap-4" aria-label="Rodapé">
        <a class="underline underline-offset-4 hover:text-foreground" href="{{ route('register') }}">Criar conta</a>
        <a class="underline underline-offset-4 hover:text-foreground" href="{{ route('login') }}">Entrar</a>
        <a class="underline underline-offset-4 hover:text-foreground" href="https://github.com/edsoncantuaria/quita">Código no GitHub</a>
    </nav>
</footer>

<style>
/* entrada suave ao rolar */
.reveal { opacity: 0; transform: translateY(18px); transition: opacity .55s ease, transform .55s ease; transition-delay: var(--delay, 0ms); }
.reveal.is-visible { opacity: 1; transform: none; }

/* assinatura: carimbo + checks */
.stamp-hero { opacity: 0; transform: scale(1.6) rotate(-12deg); transition: opacity .25s ease, transform .35s cubic-bezier(.2,.8,.2,1); }
.hero-check { display: flex; align-items: center; gap: .6rem; color: var(--q-muted-foreground); }
.hero-check-dot { width: .85rem; height: .85rem; border-radius: 999px; border: 2px solid var(--q-border); flex: 0 0 auto; transition: background-color .25s ease, border-color .25s ease, box-shadow .25s ease; background: transparent; }
.hero-check.is-done { color: var(--q-foreground); }
.hero-check.is-done .hero-check-dot { background: var(--q-success); border-color: var(--q-success); box-shadow: inset 0 0 0 2px var(--q-card); }

#hero-ficha.is-paid .stamp-hero { opacity: .95; transform: scale(1) rotate(-12deg); }
#hero-ficha.is-paid #hero-band { background: var(--q-success); color: #fff; }

/* hover/foco coerente */
.ficha { transition: transform .2s ease, box-shadow .2s ease; }
.ficha:hover { transform: translateY(-2px); }
a:focus-visible, button:focus-visible, summary:focus-visible { outline: 2px solid var(--q-primary); outline-offset: 3px; }

@media (prefers-reduced-motion: reduce) {
    .reveal { opacity: 1 !important; transform: none !important; transition: none !important; }
    .stamp-hero { transition: none !important; }
    .hero-check-dot { transition: none !important; }
    .ficha { transition: none !important; }
    .ficha:hover { transform: none; }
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

    // Contadores (uma vez, números reais)
    const counters = document.querySelectorAll('.counter[data-target]');
    const animateCount = (el) => {
        const target = parseInt(el.dataset.target, 10) || 0;
        if (reduce) { el.textContent = String(target); return; }
        const t0 = performance.now();
        const dur = 900;
        const step = (now) => {
            const p = Math.min((now - t0) / dur, 1);
            const ease = 1 - Math.pow(1 - p, 3);
            el.textContent = String(Math.round(target * ease));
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

    // Assinatura: ficha recebe o carimbo QUITADO e confere linha a linha
    const ficha = document.getElementById('hero-ficha');
    const bandText = document.getElementById('hero-band-text');
    const steps = Array.from(document.querySelectorAll('.hero-check'));

    const setPaid = (paid) => {
        ficha.classList.toggle('is-paid', paid);
        const stamp = document.getElementById('hero-stamp');
        if (stamp) stamp.classList.toggle('is-animated', paid);
        bandText.textContent = paid ? 'Paga · conferida' : 'Aguardando pagamento';
    };
    const setStep = (i) => { steps.forEach((s, idx) => s.classList.toggle('is-done', idx <= i)); };
    const resetHero = () => { setPaid(false); steps.forEach(s => s.classList.remove('is-done')); };

    if (reduce) {
        // estado final estático: tudo conferido e quitado (conteúdo completo)
        setStep(steps.length - 1);
        setPaid(true);
        return;
    }

    let played = false;
    const play = () => {
        if (played) return;
        played = true;
        resetHero();
        steps.forEach((_, i) => { setTimeout(() => setStep(i), 500 + i * 700); });
        setTimeout(() => setPaid(true), 500 + steps.length * 700 + 250);
    };

    if (!('IntersectionObserver' in window)) { play(); return; }
    const hio = new IntersectionObserver((entries) => {
        entries.forEach(e => { if (e.isIntersecting) { play(); hio.disconnect(); } });
    }, { threshold: 0.35 });
    if (ficha) hio.observe(ficha);
})();
</script>
</body>
</html>
