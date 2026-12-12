# Contribuindo com o Nulva

Obrigado por ajudar. Este guia é para você ir do `git clone` ao pull request sem precisar perguntar nada antes.

**Idioma:** código, docs e commits em inglês ou português são aceitos; prefira português nas issues/PRs deste projeto (produto BR). Seja claro.

## Antes de codar

- Para mudança pequena/bug óbvio: pode abrir PR direto.
- Para mudança grande: abra uma issue descrevendo o problema/abordagem antes para não gastar esforço à toa.

## Setup

Requisitos: PHP 8.3+, Composer, Node 22+.

```bash
git clone <este-repo>
cd cobranca-pix
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

Conta de demo (seed): `demo@nulva.example` / `nulva-demo-2026` (apenas local).

## Verificando seu ambiente

Rode antes de abrir PR (é o mesmo gate do CI):

```bash
composer run check   # pint --test + phpstan (Larastan nível 5) + php artisan test
npm run check        # tokens WCAG AA + consistência de cópia
```

E2E (opcional localmente, requer Playwright/Chromium):

```bash
npx playwright test
```

## Como o projeto é organizado

```text
app/Http/Controllers/   Controllers finos (HTTP in/out)
app/Services/            Regras de negócio (cobrança, reconciliação, importação)
app/Services/Statement/  Parsers OFX/CSV, matcher e aplicação do extrato
app/Support/             Utilitários puros (Money, PixBrCode/CRC16)
app/Models/              Eloquent + transições de estado (Charge)
resources/views/         Blade + Alpine.js (landing em landing/index.blade.php)
design/tokens.json       Fonte de verdade dos tokens (gera CSS)
docs/                    Decisões, revisão, identidade, capturas
e2e/                     Playwright + axe
```

## Regras da casa

- Validação no servidor é autoridade; mensagens em pt-BR, humanas.
- Não use `DB::statement`/SQL solto sem necessidade; use Eloquent/query builder.
- Não coloque segredo em código ou commit (`.env` não vai pro git).
- Mudança de regra de negócio/validação precisa de teste (positivo + negativo/borda).
- Mudança visual relevante: atualize captura (`npm run screenshots`).
- Sem `any`/gambiarras silenciosas; erro deve ser tratado com mensagem útil.

## Commits e PR

- Branch a partir de `main`: `fix/...`, `feat/...`, `docs/...`.
- Commits curtos, no imperativo. Sem trailer de co-autoria de IA.
- PR com: o que mudou, como testar, captura antes/depois se houver UI.
- CI precisa estar verde.

## Licença

Ao contribuir, você concorda que sua contribuição será licenciada sob a [MIT](LICENSE).
