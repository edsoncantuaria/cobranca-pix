# Revisão honesta: v0.3.0

Régua: meta final >= 9,3; profundidade >= 9,0; acabamento visual >= 9,0. Notas dadas só pelo que foi verificado nesta máquina.

| Eixo | Nota | Justificativa |
|---|---:|---|
| **Profundidade de produto** | **9,1** | Ciclo completo de cobrança pontual: criar, QR e copia-e-cola com CRC válido, link público, simulação, webhook assinado idempotente, conferência com decisão do dono (aceitar diferença), recibo, filtros e totais, recuperação de senha real. v0.3.0 soma conciliação por extrato (OFX/CSV) com prévia, confiança, ambiguidade e aplicação idempotente. Fica em 9,1 e não acima porque o recorte é deliberado: sem PSP real, sem Open Finance, sem baixa automática de extrato, sem lembretes automáticos nem cobrança recorrente. |
| **Acabamento visual** | **9,2** | Sistema A escolhido entre três no Stitch; telas internas seguem o mesmo sistema. A importação de extrato usa os componentes existentes (cards, tabela, badges, modal do sistema) e foi verificada em desktop/tablet/mobile (capturas em `docs/screenshots/`). axe sem violação séria nas telas verificadas pelo e2e. |
| **Engenharia e verificação** | **9,4** | 92 testes PHPUnit (357 asserções), Pint e Larastan nível 5 limpos, 5 e2e Playwright com axe (desktop e mobile, sem estouro horizontal), guarda e2e contra `alert`/`confirm` nativos, tokens com WCAG AA, `npm run check` limpo. Parsers e matcher cobertos por testes de borda (BOM, ISO-8859-1, débito, milhar, FITID repetido, arquivo vazio/inválido, empate, cobrança disputada, idempotência, IDOR, limites). |
| **Nota final** | **9,2** | Um décimo abaixo da meta de 9,3. |

## O que separa de 9,3
- Sem lembretes automáticos (decisão de recorte).
- Conciliação por extrato é por valor/txid/nome: útil, mas não substitui Open Finance/retorno bancário real.
- Landing com Lighthouse de desempenho 94 (medido na v0.2.0; não re-medido nesta iteração).
- Recuperação de senha e recibo sem protótipo próprio no Stitch (seguem o sistema).

## Limites que continuam
- Pix é BR Code **estático com chave fictícia**; o recebimento só existe por simulação, webhook enviado pelo próprio usuário ou importação de extrato. Nada foi testado com banco real.
- O `txid` no BR Code estático é decorativo para bancos reais (eles não devolvem o txid de QR estático); aqui ele só liga o aviso à cobrança.
- Importação de extrato: não é Open Finance, não se conecta ao banco e não baixa extrato sozinho. Formatos suportados: OFX 1.x/2.x e CSV (`;` ou `,`). Limite de 2 MB e 2.000 lançamentos. O arquivo não é guardado.
- Lighthouse medido só nas páginas públicas (v0.2.0); as autenticadas passam pelo axe.
- Somente tema claro.
- Sem deploy: nenhuma publicação foi feita (aguarda autorização).

## Defeitos achados e corrigidos nesta iteração
- Validação de upload aceita arquivo por conteúdo (parser decide OFX/CSV) e retorna erro claro em português para formato inválido, vazio ou acima do limite (sem 500).
- Casamento de cobrança duplicada na mesma importação é bloqueado (maior confiança/mais antigo vence; o perdedor exige escolha).
- Reimportação do mesmo lançamento (mesmo `external_id`) é detectada e não reaplica.
