<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>Quita · Cobrança Pix com QR e conferência para MEI e autônomo</title>
</head>
<body class="overflow-x-hidden">
@php $fixture = trim(file_get_contents(base_path('fixtures/pix-payload-demo.txt'))); @endphp
<header class="mx-auto flex max-w-6xl items-center justify-between px-5 py-5">
    <a href="{{ route('landing') }}" class="flex items-center gap-2.5"><img src="/brand/mark-light.svg" alt="" class="size-9" width="36" height="36"><span class="text-xl font-bold tracking-tight">Quita</span></a>
    <nav class="flex items-center gap-2" aria-label="Acesso">
        <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-sm font-semibold hover:bg-muted">Entrar</a>
        <a href="{{ route('register') }}" class="btn btn-primary h-10">Criar conta</a>
    </nav>
</header>

<main id="conteudo">
    <section class="mx-auto grid max-w-6xl items-center gap-10 px-5 pb-20 pt-8 lg:grid-cols-[1.15fr_0.85fr] lg:pt-16">
        <div>
            <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Cobrança Pix para MEI e autônomo</p>
            <h1 class="mt-4 text-[clamp(3.6rem,11vw,8.5rem)] font-extrabold leading-[0.9] tracking-[-0.045em]">Cobrou.<br><span class="relative inline-block">Quitou.<span class="absolute -bottom-1 left-0 -z-10 h-[0.28em] w-full bg-amber" aria-hidden="true"></span></span></h1>
            <p class="mt-8 max-w-md text-xl leading-snug text-muted-foreground">Gere a cobrança, mostre o QR e confira se o valor que chegou é o valor que você pediu.</p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="btn btn-primary h-12 px-6 text-base">Criar cobrança grátis</a>
                <a href="#como" class="px-2 py-3 text-sm font-semibold underline underline-offset-4">Ver como funciona</a>
            </div>
        </div>
        <div class="relative mx-auto w-full max-w-[22rem] lg:mr-0">
            <div class="ficha rotate-[3deg] shadow-[10px_10px_0_0_var(--q-foreground)]" aria-hidden="true">
                <div class="ficha-band ficha-band-open"><span>Aguardando pagamento</span><span>QT-0148</span></div>
                <div class="px-6 pb-5 pt-5">
                    <p class="font-mono text-[11px] uppercase tracking-wider text-muted-foreground">Valor a pagar</p>
                    <p class="money text-6xl">R$ 25,00</p>
                    <p class="mt-1 text-muted-foreground">Consultoria de 1 hora</p>
                </div>
                <div class="picote"></div>
                <div class="p-6"><div class="mx-auto w-48">{!! \App\Support\PixBrCode::toSvg($fixture) !!}</div></div>
            </div>
        </div>
    </section>

    <section id="como" class="mx-auto max-w-6xl px-5 pb-24" aria-labelledby="como-t">
        <h2 id="como-t" class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Três fichas, uma cobrança</h2>
        <div class="mt-8 grid items-start gap-6 md:grid-cols-3">
            <article class="ficha md:mt-0">
                <div class="ficha-band ficha-band-open"><span>1 · Gera</span><span>10 s</span></div>
                <div class="p-6"><p class="text-3xl font-bold tracking-tight">Valor, nome e vencimento.</p><p class="mt-3 text-muted-foreground">Preencha três campos e veja a ficha do pagador se montar ao lado, antes de salvar.</p></div>
                <div class="picote"></div>
                <p class="p-6 font-mono text-xs text-muted-foreground">QT-0001 · R$ 180,00 · hoje</p>
            </article>
            <article class="ficha md:mt-14">
                <div class="ficha-band ficha-band-open"><span>2 · Paga</span><span>QR + link</span></div>
                <div class="p-6"><p class="text-3xl font-bold tracking-tight">O pagador escaneia ou copia.</p><p class="mt-3 text-muted-foreground">QR grande, código copia-e-cola e um link que abre a ficha no celular dele.</p></div>
                <div class="picote"></div>
                <div class="grid place-items-center p-6"><div class="w-28">{!! \App\Support\PixBrCode::toSvg($fixture) !!}</div></div>
            </article>
            <article class="ficha md:mt-28">
                <div class="ficha-band ficha-band-paid"><span>3 · Confere</span><span>14:07</span></div>
                <div class="p-6"><p class="text-3xl font-bold tracking-tight">Casou, ou avisa a diferença.</p><p class="mt-3 text-muted-foreground">Cada aviso é comparado com a cobrança. Valor diferente fica pendente até você decidir.</p></div>
                <div class="picote"></div>
                <div class="flex justify-center p-6"><div class="stamp size-28 text-base" role="img" aria-label="Quitado">Quitado</div></div>
            </article>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-5 pb-24" aria-labelledby="antes-t">
        <h2 id="antes-t" class="max-w-2xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Cobrar no grito ou entregar uma ficha.</h2>
        <div class="mt-10 grid items-stretch gap-6 lg:grid-cols-2">
            <div class="rounded-md border border-dashed border-input bg-muted p-6">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">O jeito de sempre</p>
                <ol class="mt-5 space-y-3 text-[15px]" aria-label="Conversa de cobrança no mensageiro">
                    <li class="max-w-[85%] rounded-md rounded-bl-none bg-card p-3 shadow-[0_1px_0_var(--q-border)]">Oi, tudo bem? Sobre o serviço da semana passada...</li>
                    <li class="max-w-[85%] rounded-md rounded-bl-none bg-card p-3 shadow-[0_1px_0_var(--q-border)]">Minha chave é a do CPF, deixa eu te mandar de novo</li>
                    <li class="ml-auto max-w-[85%] rounded-md rounded-br-none bg-amber p-3 text-amber-foreground">Paguei ontem, vê aí</li>
                    <li class="ml-auto max-w-[85%] rounded-md rounded-br-none bg-amber p-3 text-amber-foreground">[print do comprovante cortado]</li>
                </ol>
                <ul class="mt-6 space-y-2 text-muted-foreground">
                    <li>Chave digitada de novo a cada cobrança.</li>
                    <li>Comprovante em imagem, conferido no olho.</li>
                    <li>Quem pagou e quem deve vive na memória.</li>
                </ul>
            </div>
            <div class="ficha flex flex-col">
                <div class="ficha-band ficha-band-paid"><span>Com o Quita</span><span>QT-0042</span></div>
                <div class="flex-1 p-6">
                    <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-muted-foreground">Uma ficha por cobrança</p>
                    <ul class="mt-5 space-y-3 text-[15px]">
                        <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">01</span>QR e copia-e-cola prontos, com o valor certo e o nome de quem recebe.</li>
                        <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">02</span>Um link para o cliente pagar sem pedir chave.</li>
                        <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">03</span>O aviso de pagamento é conferido contra a cobrança: casou, valor diferente ou sem cobrança.</li>
                        <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">04</span>Pagou, vira recibo em PDF com o carimbo.</li>
                    </ul>
                </div>
                <div class="picote"></div>
                <div class="flex items-center justify-between p-5"><p class="text-sm text-muted-foreground">Cada cobrança tem estado e histórico.</p><div class="stamp size-24 text-[11px]" role="img" aria-label="Quitado">Quitado</div></div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-5 pb-24" aria-labelledby="faq-t">
        <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
            <h2 id="faq-t" class="text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Perguntas antes de criar a conta.</h2>
            <div class="border-t border-border">
            <details class="group border-b border-border py-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold">O Quita recebe o dinheiro por mim?<span class="font-mono text-xl text-muted-foreground transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                <p class="mt-2 max-w-2xl text-muted-foreground">Não. O Pix cai direto na sua conta. O Quita gera a ficha com QR e copia-e-cola e confere o aviso de pagamento contra a cobrança.</p>
            </details>
            <details class="group border-b border-border py-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold">De onde vem o aviso de que o cliente pagou?<span class="font-mono text-xl text-muted-foreground transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                <p class="mt-2 max-w-2xl text-muted-foreground">De um webhook assinado (HMAC-SHA256) que seu banco ou PSP envia para o endereço da sua conta. Nesta demonstração o pagamento é simulado por um botão ou por um aviso que você mesmo envia.</p>
            </details>
            <details class="group border-b border-border py-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold">E se o cliente pagar um valor diferente?<span class="font-mono text-xl text-muted-foreground transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                <p class="mt-2 max-w-2xl text-muted-foreground">A cobrança não vira paga sozinha. O aviso fica na Conferência como valor diferente e você decide se aceita.</p>
            </details>
            <details class="group border-b border-border py-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold">Posso usar com dinheiro de verdade?<span class="font-mono text-xl text-muted-foreground transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                <p class="mt-2 max-w-2xl text-muted-foreground">Ainda não. A chave Pix da demonstração é fictícia e não há banco ou PSP oficial por trás.</p>
            </details>
            <details class="group border-b border-border py-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold">Preciso de CNPJ?<span class="font-mono text-xl text-muted-foreground transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                <p class="mt-2 max-w-2xl text-muted-foreground">Não. Serve para MEI e para autônomo: você informa o nome de quem recebe e emite as fichas.</p>
            </details>
            </div>
        </div>
    </section>

    <section class="bg-amber text-amber-foreground" aria-labelledby="demo-t">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-5 py-10">
            <h2 id="demo-t" class="max-w-xl text-2xl font-bold leading-tight tracking-tight sm:text-3xl">Demonstração: nenhum dinheiro real, nenhum banco ou PSP oficial por trás.</h2>
            <p class="max-w-sm text-sm leading-relaxed">O QR usa uma chave Pix fictícia. O pagamento é simulado por um botão ou por um aviso assinado que você mesmo envia.</p>
        </div>
    </section>
</main>

<footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-10 text-sm text-muted-foreground">
    <p>Quita · versão {{ config('quita.version') }}. Projeto de portfólio.</p>
    <nav class="flex gap-5" aria-label="Rodapé"><a href="{{ route('login') }}" class="underline underline-offset-4">Entrar</a><a href="{{ route('register') }}" class="underline underline-offset-4">Criar conta</a></nav>
</footer>
@include('partials.toast')
</body>
</html>
