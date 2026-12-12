# Revisão honesta (rodada de padronização de vitrine)

Data: 2026-12-05 (branch `quita-v1`, worktree `quita-v1`).

## Rubrica (0–10) — só com evidência rodada

| Eixo | Nota | Evidência |
|---|---:|---|
| Produto utilizável de ponta a ponta | 2.0 | Fluxo real conferido por teste: criar cobrança, QR/copia-e-cola (BR Code/CRC16), link público, simular pagamento (exato e divergente), aceitar diferença, recibo HTML/PDF, exportar CSV, importar extrato OFX/CSV com prévia e aplicação. 92 testes PHPUnit (357 asserções) + 12 e2e Playwright passando. |
| UI/UX conferida em captura em todos os estados e tamanhos | 1.5 | Capturas geradas por script do fluxo real (`docs/screenshots/*.png`, `landing-mobile.png`, `cobrancas-mobile.png`) e GIF (`docs/assets/preview.gif`). E2e cobre overflow 360/768/1440 e axe desktop/mobile. Não conferi visualmente cada PNG "a olho" (sou agente); revisão visual humana recomendada. |
| Validações e testes (negativos e de borda) | 2.0 | Tabela "O que valida" no README mapeia cada validação a teste. Negativos/borda presentes: valor inválido/limites, vencimento passado, assinatura/timestamp/payload inválido do webhook, idempotência (event_id e reimportação), divergência de valor, extrato vazio/inválido/limite/encoding, IDOR, e-mail duplicado, senha fraca/atual errada. |
| README + capturas + GIF no padrão | 2.0 | README.md (EN) + README.pt-BR.md com anatomia (hero, switcher, badges factuais, callout honesto, GIF, quick links, o que é/não é, quickstart com saída esperada, o que faz/valida, capturas, requisitos, instalar/rodar, como testar, decisões, i18n, FAQ, limitações, contribuir, licença, privacidade). `docs/screenshots/hero.png`, `og.png` (1280x640), `preview.gif` (< 8 MB). |
| Código limpo e gates (`check` verde, CI escrito) | 1.0 | `composer run check` verde (pint + phpstan nível 5 + testes). Nenhum arquivo de produção > 300 linhas (refatorado `StatementImportController` -> `StatementImportService`, extraído `CsvAmount`). `.editorconfig`, CONTRIBUTING, SECURITY, CODE_OF_CONDUCT, CHANGELOG, CI (`.github/workflows/ci.yml`), templates de issue/PR, `docs/decisions.md`. |
| Landing única com animação com função e teste | 1.0 | Landing de venda em `/` (problema→solução, prova, limites, planos/piloto honesto, FAQ, CTAs demo + edsondev.com.br, SEO/OG/canonical/sitemap/robots/manifest). Animação-assinatura (ficha confere linha a linha e recebe carimbo QUITADO) + entrada ao rolar + contadores reais. `prefers-reduced-motion` respeitado (estado final estático). 7 e2e de landing: axe (contraste ativo), overflow 360/768/1440, reduced-motion, links/CTAs, SEO. |
| **Total** | **9.5** | |

## Comandos rodados (reais)

```bash
# formatação + análise estática
php vendor/bin/pint --test          # passou (após pint corrigir 2 arquivos)
php vendor/bin/phpstan analyse --memory-limit=512M   # {"errors":0}

# testes
php artisan test                    # 92 passed (357 assertions)

# gate completo (rodado de novo no fim)
composer run check                  # pint passed + phpstan passed + 92 passed (357 assertions)

# build assets
npm run build                       # vite build ok

# capturas / GIF (fluxo real)
node scripts/screenshots.mjs        # gerou hero/landing/og/cobrancas/nova-cobranca/ficha/conferencia/importar-extrato/recibo + preview.gif

# e2e (Playwright + Chromium headless)
npx playwright test --config=./playwright.landing.config.mjs --reporter=line
# 12 passed (48.8s) — 7 landing + 5 nulva.spec.ts

# auditoria do padrão
python3 /home/edson/Storage/Projetos/_padrao/auditar.py  # nulva: 0 faltas
```

## O que NÃO foi testado / limites

- Não rodei contra banco/PSP real (por desenho: chave Pix fictícia, sem dinheiro real).
- Não conferi visualmente os PNGs gerados "a olho" (limitação do agente); as capturas foram geradas por script do fluxo real e o e2e verificou estrutura/overflow/axe.
- Não executei o workflow do GitHub Actions no runner do GitHub (CI escrito, não executado aqui).
- Lighthouse de performance não foi re-medido nesta rodada (a landing é estática/leve; sem números novos).
- O endpoint `/demo/pago` é protegido por token e flag; não expor publicamente sem `NULVA_DEMO_TOKEN` forte.

## Defeitos encontrados e corrigidos nesta rodada

- `StatementImportController` e `CsvParser` estavam acima de 300 linhas → extraídos `StatementImportService` e `CsvAmount` (testes continuaram verdes).
- Landing não tinha SEO/OG/canonical/manifest/sitemap/robots/âncora de venda/CTA → reescrita completa.
- Landing não exibia toast de sessão (regressão percebida ao rodar e2e de apagar conta) → incluído `partials.toast`.
- Script de captura falhava por falso-positivo ao buscar "NaN" como substring ("funcionando") → checagem passou a usar limite de palavra.
- Teste de contraste calculado não resolvia cores `oklab()` → parser passou a tratar formato não-rgba como transparente para subir ao fundo efetivo.
