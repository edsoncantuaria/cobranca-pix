# Changelog

## Unreleased
### Rebrand: Quita passa a se chamar Nulva
- Nome, logo, favicon, ícones PWA, imagem OG, landing, telas, e-mails, recibo PDF e documentação.
- Identidade "Campo Pix": campo verde `#0E7A5F`, ficha clara por cima, carimbo "Quitado" e estados com ícone e rótulo (`docs/identidade.md`).
- Código exibido das cobranças passa de `QT-0001` para `NV-0001` (calculado a partir de `seq`; não há migration).
- Identificadores renomeados: `config/nulva.php`, `NULVA_DEMO_TOKEN`, prefixo de `txid` e conta demo `demo@nulva.example`. Instalação existente precisa atualizar o `.env`; `txid` já gravado continua valendo.

### Added
- Parcelamento na criação (2 a 12x): valor dividido em centavos com a sobra na última parcela, vencimentos mensais, `txid`, QR/copia-e-cola e estado próprios por parcela (`installments`).
- Pagamento parcial na ficha pública ("Pagar parte": metade ou valor livre, mín. R$ 1,00, máx. o que falta) com QR e `txid` próprios; parciais se acumulam e quitam parcela/cobrança pela soma (`charge_payments`).
- "Pago até agora / Falta" na ficha pública, ficha do dono e lista; estado `parcial` ("Parcialmente paga"); totais da lista usam o acumulado real.
- Recibo HTML/PDF por parcela (`/p/{token}/parcela/{n}/recibo[.pdf]`) e comprovante por pagamento parcial (`/p/{token}/pagamento/{id}/recibo[.pdf]`); 404 enquanto não pago. Recibo total mantido.
- Simulação de pagamento por parcela na ficha do dono (demo).
- Chave Pix do lojista em Configurações (CPF, CNPJ, e-mail, telefone, aleatória) usada nas novas cobranças; sem ela, vale a chave fictícia de demonstração.
- Seed demo com cobrança parcelada (3x, 1ª paga) e cobrança com pagamento parcial; capturas novas (parcelas, pagar parte, recibo por parcela).
- Testes PHPUnit novos (101 no total) e e2e `e2e/pagamentos.spec.ts` (13 no total) com axe e overflow em 360/768/1440.

### Changed
- Aceitar uma diferença de valor na conferência registra baixa parcial e nunca quita a cobrança por valor menor que o devido.
- Duplicar preserva o parcelamento, com vencimentos novos a partir de +7 dias.
- Conferência reconhece `txid` de cobrança, parcela e pagamento parcial; idempotência por `event_id` mantida.

## 0.3.1 (2026-12-05)
### Added
- README.md (EN) + README.pt-BR.md no padrão de vitrine (switcher, quickstart com saída esperada, o que é/não é, tabela "O que valida" mapeada a testes, capturas, decisões).
- Landing de venda (`/`) com SEO (meta/OG/canonical), sitemap/robots/manifest, seções de problema→solução, recursos com prova, limites, planos/piloto, FAQ e CTAs (demo + edsondev.com.br).
- Animação-assinatura no hero (ficha que confere e recebe carimbo QUITADO) com `prefers-reduced-motion` (estado final estático) e entrada ao rolar (IntersectionObserver).
- Script determinístico `npm run screenshots` (Playwright + ffmpeg) gerando hero/landing/cobranças/nova/ficha/conferência/importar-extrato/recibo, `og.png` (1280x640) e `docs/assets/preview.gif`.
- CONTRIBUTING.md, SECURITY.md, CODE_OF_CONDUCT.md, templates de issue/PR, CI (`composer run check` + `npm run check`).
- `docs/decisions.md` com mapeamento da referência `laravel/laravel` para o código.

### Changed
- `StatementImportController` ficou fino; lógica movida para `app/Services/Statement/StatementImportService.php`. `CsvAmount` extraído do `CsvParser` (nenhum arquivo de produção > 300 linhas).
- `composer.json` com scripts `lint/format/format:check/typecheck/check`; `AGENTS.md` curto com comandos do projeto.
- 7 testes e2e de landing (axe com contraste ativo, overflow 360/768/1440, reduced-motion, links/CTAs, SEO).

## 0.3.0 (2026-12-04)
### Added
- Importar extrato bancário (OFX 1.x SGML e 2.x XML; CSV com `;` ou `,`, BOM e decimal brasileiro) para conciliar créditos com cobranças abertas.
- Prévia da conciliação com confiança (Forte, Provável, Ambíguo, Sem cobrança, Já importado), seleção acessível e aplicação confirmada por modal do sistema.
- Casamento por txid no histórico, por valor exato (com afinidade de nome) e tratamento de ambiguidade; uma cobrança não é casada duas vezes na mesma importação.
- Aplicação idempotente reaproveitando o conciliador existente (`stmt:` + id externo, origem `extrato`), com bloqueio de reimportação do mesmo lançamento.
- Fixtures sintéticas de exemplo (OFX ISO-8859-1 e CSV) e download pela própria tela, sem arquivo real no repositório.
- Limites e erros claros em português (2 MB, 2.000 lançamentos, formato não reconhecido) e proteção por autenticação/throttle.

### Changed
- Tela de Conferência ganhou acesso a "Importar extrato".
- 92 testes PHPUnit e 5 e2e Playwright com axe cobrindo o fluxo de importação.

## 0.2.0 (2026-12-04)
### Added
- Telas internas redesenhadas a partir de protótipos do Stitch: Configurações (quem recebe, conta, senha, webhook com copiar/mostrar, zona de perigo), Recebidos (período, totais, agrupado por dia), Cadastro (lista de primeiros passos, força da senha, aviso de demonstração) e páginas de erro 403, 404, 419, 429, 500 e 503 no visual do produto.
- Recibo em PDF gerado no servidor (dompdf), exportação CSV dos recebidos (com neutralização de fórmulas de planilha) e duplicar cobrança.
- Alterar nome, e-mail e senha (com senha atual; derruba os outros aparelhos) e apagar a conta (com senha e modal do sistema).
- Cabeçalhos de segurança, proxies confiáveis por `TRUSTED_PROXIES`, e-mail de recuperação de senha com a marca.
- Lista de cobranças no celular com totais 2x2, abas roláveis e botão flutuante.
### Changed
- 56 testes PHPUnit e e2e cobrindo PDF, CSV, apagar conta e as novas telas com axe.

## 0.1.0 (2026-12-04)
### Added
- Cobranças Pix com QR e copia-e-cola (BR Code estático com CRC16), estados aberta, paga e expirada, link público do pagador e recibo HTML.
- Webhook assinado (HMAC-SHA256 com carimbo de tempo), `POST /demo/pago` com token, simulação na interface, idempotência por `event_id`.
- Conferência com resultados casou, valor diferente (aceite com modal), já paga e sem cobrança.
- Login, cadastro e recuperação de senha reais, sem credenciais na interface.
- Modal de confirmação do sistema para ações destrutivas; teste e2e proíbe diálogos nativos.
- Identidade Ficha Marinho e Âmbar (tokens com checagem WCAG AA), logo, favicon, PWA e imagem OG.
- Dockerfile, CI, seed de demonstração.
