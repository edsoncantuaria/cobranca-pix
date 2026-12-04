# Revisão honesta: v0.2.0

Régua: meta final >= 9,3; profundidade >= 9,0; acabamento visual >= 9,0. Notas dadas só pelo que foi verificado nesta máquina.

| Eixo | Nota | Justificativa |
|---|---:|---|
| **Profundidade de produto** | **9,0** | Ciclo completo de cobrança pontual: criar, QR e copia-e-cola com CRC válido, link público, simulação, webhook assinado idempotente, conferência com decisão do dono (aceitar diferença), recibo, filtros e totais, recuperação de senha real. Fica em 9,0 e não acima porque o recorte é deliberado: sem PSP real, sem lembretes automáticos nem cobrança recorrente. |
| **Acabamento visual** | **9,2** | Sistema A escolhido entre três no Stitch; oito telas prototipadas e validadas (ficha, ficha paga, nova cobrança, lista, conferência, mobile, login, landing). Telas internas de cadastro, recebidos, configurações, estados de erro e lista mobile prototipadas no Stitch e reproduzidas no código (com ajustes: sem dados falsos de CNPJ, sem rótulo MEI fixo). Landing própria, mais ousada que o protótipo. axe sem violação séria em 14 telas/estados. |
| **Engenharia e verificação** | **9,3** | 56 testes PHPUnit (240 asserções), Pint e Larastan nível 5 limpos, 4 e2e Playwright com axe (desktop e mobile, sem estouro horizontal), guarda e2e contra `alert`/`confirm` nativos, tokens com WCAG AA, Lighthouse mobile 94 a 100, container sob 192 MiB (pico 55,6 MiB). |
| **Nota final** | **9,2** | Um décimo abaixo da meta de 9,3. |

## O que separa de 9,3
- Sem lembretes automáticos (decisão de recorte, mas limita a profundidade).
- Landing com Lighthouse de desempenho 94 (LCP afetado pelo QR SVG grande do hero e pelas fontes).
- Recuperação de senha e recibo sem protótipo próprio no Stitch (seguem o sistema).

## Limites que continuam
- Pix é BR Code **estático com chave fictícia**; o recebimento só existe por simulação ou webhook enviado pelo próprio usuário. Nada foi testado com banco real.
- O `txid` no BR Code estático é decorativo para bancos reais (eles não devolvem o txid de QR estático); aqui ele só liga o aviso à cobrança.
- Lighthouse medido só nas páginas públicas; as autenticadas passam pelo axe.
- Somente tema claro.
- Sem deploy: nenhuma publicação foi feita (aguarda autorização).

## Defeitos achados e corrigidos na revisão
- Círculos do picote ficavam claros sobre o painel marinho do login; agora usam a cor do painel (variável `--picote-bg`).
- Rótulo da conferência com espaço antes dos dois pontos.
- Análise estática não inferia `Carbon` nos campos de data; resolvido com `@property` nos modelos.
