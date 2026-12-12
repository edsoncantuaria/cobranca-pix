# Nulva

Aplicação Laravel (PHP 8.3+, SQLite, Blade/Alpine/Tailwind). Produto de demonstração: cobrança Pix com QR e conferência.

## Comandos

```bash
composer run setup      # install + .env + key + migrate + npm install/build
composer run dev        # ambiente de desenvolvimento (serve/queue/logs/vite)
composer run check      # gate: pint --test + phpstan + php artisan test
composer run test       # testes PHPUnit
composer run lint       # pint --test
composer run format     # pint (corrige estilo)

npm run build           # build dos assets (Vite)
npm run dev             # Vite em watch
npm run check           # tokens WCAG AA + consistência de cópia
npm run screenshots     # gera capturas em docs/screenshots/ e preview.gif
npx playwright test     # e2e (desktop + mobile)
```

## Convenções

- Controllers finos; regra de negócio em `app/Services/` (e `app/Services/Statement/`); utilitários puros em `app/Support/`.
- Validação no servidor é autoridade; mensagens em pt-BR.
- Não commitar `.env` nem segredos. Não mover dinheiro real (chave Pix fictícia).
- Mudança de regra/validação => teste (positivo + negativo/borda).
- Rodar `composer run check` antes de concluir.
