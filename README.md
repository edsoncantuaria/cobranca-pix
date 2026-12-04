# Quita

**Cobrou. Quitou.** Cobrança Pix com QR e conferência para MEI e autônomo: gere a ficha, mostre o QR, confira se o valor que chegou é o valor que você pediu.

> **ATENÇÃO: DEMONSTRAÇÃO, NENHUM DINHEIRO REAL.**
> O QR usa uma chave Pix **fictícia** (`quita-demo-fixture-0000`). Nenhum banco, PSP ou conta é consultado. O "pagamento" é simulado por um botão ou por um aviso assinado que você mesmo envia. Não aponte um app bancário para mover dinheiro de verdade: não há conta recebedora por trás.

![Cobranças](docs/img/cobrancas.png)

## O que faz

- **Nova cobrança** com valor em reais (`1.250,50`), descrição, pagador e vencimento; pré-visualização ao vivo da ficha que o pagador vai ver.
- **Ficha de cobrança** com QR grande, código **copia-e-cola** (BR Code estático EMV com CRC16 conferido), andamento (criada, aguardando, paga) e link público para o pagador (`/p/{token}`).
- **Estados**: `aberta`, `paga`, `expirada`. Transições testadas: aberta para paga ou expirada, expirada ainda aceita pagamento tardio, paga é final e idempotente.
- **Aviso de pagamento** por webhook assinado (HMAC-SHA256 com carimbo de tempo) ou `POST /demo/pago` com token de demonstração. Reenviar o mesmo `event_id` não duplica nada.
- **Conferência**: cada aviso é comparado com a cobrança. Resultados: casou, valor diferente (fica pendente até você aceitar, com modal de confirmação), cobrança já paga, sem cobrança correspondente.
- **Importar extrato** (OFX/CSV): quem não tem webhook envia o extrato do banco e o Quita sugere o casamento com cobranças abertas; nada é marcado como pago sem confirmação.
- **Recibo** em HTML e em PDF (gerado no servidor), com aviso de demonstração. **Recebidos** por período com exportação CSV. **Duplicar** cobrança.
- **Conta**: alterar dados e senha, apagar a conta (com senha). Cabeçalhos de segurança; atrás de proxy, defina `TRUSTED_PROXIES`.
- Listagem com totais, filtros (todas, abertas, pagas, vencidas) e busca; mobile com barra inferior.
- Login, cadastro e recuperação de senha **reais** (e-mail com link de uso único). Nenhuma credencial aparece na interface.
- Toda confirmação (apagar cobrança, aceitar diferença, renovar segredo do webhook, aplicar extrato) usa um **modal do sistema** acessível; nunca o diálogo nativo do navegador, e um teste e2e garante isso.

## Recorte frente aos outros projetos da vitrine

| Projeto | Foco | O que o Quita **não** faz |
|---|---|---|
| Point Of Sale (#33) | Caixa, estoque, venda mista, fechamento | Não tem caixa, estoque nem venda; só a cobrança Pix avulsa e sua conferência |
| Assistente de cobrança (#3) | Régua e mensagens de cobrança | Não envia lembretes nem automatiza cobrança recorrente; o link/WhatsApp é um atalho manual |
| **Quita (#52)** | Cobrança Pix pontual com QR, conferência e recibo | Não fala com PSP real, não é Open Finance, não emite nota fiscal |

## Rodar localmente

Requisitos: PHP 8.3+, Composer, Node 22+.

```bash
composer install
npm ci && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite   # ou deixe o Laravel criar
php artisan migrate --seed
php artisan serve
```

Conta de demonstração criada pelo seed (existe só no seed, nunca na tela):
`demo@quita.example` / `quita-demo-2026`. Ou crie a sua em `/criar-conta`.

Para exercitar o endpoint de demonstração, defina `QUITA_DEMO_TOKEN` no `.env`:

```bash
curl -X POST http://127.0.0.1:8000/demo/pago \
  -H "X-Demo-Token: $QUITA_DEMO_TOKEN" -H "Content-Type: application/json" \
  -d '{"txid":"QUITA…"}'            # txid aparece na ficha; "amount_cents" opcional
```

### Webhook assinado

`POST /webhooks/pix/{token}` (endereço e segredo em **Configurações**). Cabeçalho `X-Quita-Signature: t=<unix>,v1=<hex>`, onde `v1 = HMAC_SHA256("<unix>.<corpo>", segredo)`; tolerância de 5 minutos.

```json
{"event_id":"abc-1","txid":"QUITA…","amount_cents":2500,"payer_name":"Marina Costa"}
```

### Importar extrato

Em **Conferência > Importar extrato**, envie um arquivo OFX ou CSV baixado do seu banco. O Quita lê os créditos, sugere o casamento com cobranças abertas e só marca como paga quando você confirma.

- **Formatos:** OFX 1.x (SGML) e 2.x (XML); CSV com cabeçalho (delimitador `;` ou `,`).
- **Casamento:** código da cobrança (txid) no histórico = Forte; valor exato com uma única cobrança aberta = Provável (nome do pagador no histórico aumenta a confiança); mais de uma cobrança com o mesmo valor = Ambíguo (você escolhe); sem valor igual = Sem cobrança.
- **Limites:** até 2 MB e 2.000 lançamentos por arquivo. O arquivo não é guardado.
- **Idempotência:** o mesmo lançamento não é aplicado duas vezes.
- **Limites honestos:** não é Open Finance, não se conecta ao banco e não baixa extrato sozinho. O casamento é por valor, código da cobrança (txid) e nome; sempre confira a prévia antes de aplicar.

## Verificações

```bash
php artisan test                 # 92 testes
vendor/bin/pint --test
vendor/bin/phpstan analyse       # Larastan nível 5
npm run check                    # tokens WCAG AA, CSS sincronizado, textos
npx playwright test              # 5 e2e com axe (desktop e mobile)
```

Números medidos e limites em [docs/relatorio.md](docs/relatorio.md) e [docs/revisao.md](docs/revisao.md). Identidade visual em [docs/identidade.md](docs/identidade.md).

## Stack

Laravel 13, PHP 8.5, Blade + Alpine.js, Tailwind v4, SQLite, `chillerlan/php-qrcode`. Docker: `docker build -t quita .` (migrações e seed opcional via `QUITA_SEED_DEMO=true`; defina `APP_KEY`).

## Licença

MIT.
