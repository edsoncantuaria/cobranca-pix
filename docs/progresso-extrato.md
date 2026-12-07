# Progresso: importar extrato (v0.3.0)

## Entregue
- Parsers em `App\Services\Statement\`:
  - `OfxParser`: OFX 1.x SGML e 2.x XML; campos STMTTRN (TRNTYPE, DTPOSTED, TRNAMT, FITID, MEMO/NAME); conversão ISO-8859-1/Windows-1252 para UTF-8; só créditos entram na conciliação (débitos ignorados e contados).
  - `CsvParser`: delimitador `;`/`,`/tab detectado; BOM; decimal com vírgula e milhar com ponto; datas `dd/mm/aaaa` e `aaaa-mm-dd`; detecção tolerante de colunas (data, histórico/descrição/lançamento/memo, valor, crédito/débito; saldo ignorado).
  - `StatementLine`: DTO imutável (date, amount_cents, memo, external_id). `external_id` vem do FITID ou hash estável (`data+valor+memo+índice de repetição`).
- Limites: 2 MB e 2.000 lançamentos; erro claro em português para arquivo vazio, inválido ou formato não reconhecido (sem 500).
- Matcher (`Matcher`/`MatchResult`): casa créditos com cobranças abertas do usuário (não pagas, não expiradas). Regras: txid no memo = Forte; valor exato com uma única cobrança = Provável (nome com token >= 3 letras em comum sobe para Forte); valor igual em mais de uma cobrança = Ambíguo (candidatos ordenados por afinidade de nome e vencimento); sem valor igual = Sem cobrança; `external_id` já importado (`stmt:*`) = Já importado. Uma cobrança não é casada duas vezes na mesma importação (maior confiança; empate: lançamento mais antigo).
- Aplicação: reaproveita `Reconciler::apply()` com `event_id = "stmt:{external_id}"`, `source = "extrato"`, `paid_at` = data do lançamento; idempotente. Valor diferente cai no fluxo existente de "valor diferente". Nada é marcado como pago sem confirmação.
- UI: link "Importar extrato" na Conferência; tela de envio com orientação honesta de onde baixar no banco; prévia com resumo, tabela (data, valor, texto, confiança, cobrança sugerida, seletor para ambíguo), checkboxes acessíveis, botão "Aplicar selecionadas" com modal do sistema (sem diálogo nativo do navegador), estados de erro/vazio. Tabela com rolagem interna (responsivo).
- Fixtures sintéticas em `database/fixtures/extratos/` (`exemplo.ofx` ISO-8859-1 SGML, `exemplo.csv` com BOM/`;`/decimal vírgula), coerentes com o seed de demo (cobranças abertas QT-0001/0002/0006/0007/0008). Download por rota autenticada.
- Rotas autenticadas com throttle por usuário: `GET/POST /conciliacao/extrato`, `GET /conciliacao/extrato/previa`, `POST /conciliacao/extrato/aplicar`, `GET /conciliacao/extrato/exemplo/{file}`.
- Segurança: ownership por usuário em consulta/aplicação; candidato aplicado precisa pertencer à prévia; IDOR coberto por teste.

## Verificação (números reais)
- PHPUnit: **92 testes**, **357 asserções**, passando (`php artisan test --compact`).
- Pint: **ok** (`vendor/bin/pint --test`).
- Larastan: **ok**, nível 5, 0 erros (`vendor/bin/phpstan analyse`).
- Playwright + axe: **5 testes**, **5 passando** (4 existentes + 1 fluxo de importação OFX/CSV, erro de arquivo inválido, modal, 1440/768/360).
- `npm run check`: ok (tokens WCAG AA, CSS sincronizado, textos sem emoji/diálogo nativo/menção a IA).

## Pendências / limites
- Não é Open Finance: não conecta ao banco nem baixa extrato sozinho.
- Casamento heurístico (valor/txid/nome); sempre depende de conferência humana na prévia.
- Parser OFX é tolerante para os formatos pedidos (1.x SGML/2.x XML), não implementação completa da especificação OFX.
- CSV depende de cabeçalho reconhecível; layouts muito fora do padrão podem exigir ajuste.
- Não houve teste com extrato real de banco (somente fixtures sintéticas).
- Lighthouse não foi re-medido nesta iteração.
- Sem Docker build (conforme pedido).
