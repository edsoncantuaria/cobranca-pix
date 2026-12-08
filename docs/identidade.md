# Identidade: Dia claro

Produto de cobrança Pix. A ideia da v2 é **clareza**: fundo quase branco, muito respiro,
cartões limpos e o verde profundo aparecendo só onde há ação ou confirmação. O único
motivo visual é a **linha do mês**: a barra de progresso do recebido no mês e o check
que se desenha (stroke-dashoffset) quando um pagamento confirma — no lugar do carimbo.

## Por que não repete os outros produtos
| Produto | Identidade | Quita |
|---|---|---|
| POS | papel térmico, tinta e terracota, IBM Plex | claro + verde, Inter + Space Grotesk |
| Brio | creme/tinta editorial, serifa de display | não reaproveita (referência só de acabamento) |
| AestheticFlow | branco e rosa | sem rosa |
| edsondev | Instrument Sans e verde | sem Instrument Sans |
| Comandê | turquesa `#0B6166` | proibido no Quita |

## Tokens (`design/tokens.json` → `npm run tokens`)
Fundo `#FCFCF8`, cartão `#FFFFFF`, tinta `#1A1D21`, secundário `#5A6472`, borda de cartão
`#E7E5DC`, borda de campo `#C9C6BB`, faixa neutra `#F1EFE8`, verde profundo `#0E6B3C`
(ação, "pago", check; hover `#0A5530`), verde suave `#E6F4EB` (selos e notas),
aguardando `#8A6D00` sobre `#FFF6DB` (só em pílulas), vencido `#B42318` sobre `#FDECEA`.
Formas: cartão raio 16, campo raio 12, botão raio 10, pílula raio 999. Sombra suave.
12 pares verificados em WCAG AA pelo script (falha a build se algum cair abaixo de 4,5:1).
Somente tema claro.

## Tipografia
- **Space Grotesk** (display): títulos, valores grandes, marca (`@fontsource/space-grotesk`).
- **Inter** (corpo e UI): `@fontsource/inter`.
- **JetBrains Mono**: códigos QT, txid, eyebrows e rótulos pequenos (`@fontsource/jetbrains-mono`).

## Nome
"Quita" lê igual em português (quitar uma dívida) e em inglês (soa como "quit-a"), sem sentido negativo; marca curta e sem colisão com o vocabulário Pix.

## Logo
Quadrado arredondado verde `#0E6B3C` com check branco. Variantes clara, escura e mono,
favicon, ícones PWA (192, 512, maskable), apple-touch e imagem OG, gerados por
`npm run logo` (`scripts/gen-logo.mjs`). Não usa o logotipo oficial do Pix nem de bancos.

## O que mudou da v1 ("Ficha Marinho e Âmbar")
Removido do produto: marinho `#0A1628` como cor dominante, âmbar `#FFCD00` como
preenchimento grande, ficha com faixa colorida no topo, picote tracejado, carimbo
"Quitado" girado, moeda que cai, sombra dura `10px 10px 0`, fontes Outfit e Space Mono,
painel lateral marinho do login, bloco marinho no `pre` de webhook.
Entrou no lugar: fundo claro com respiro, pílula de estado com ponto, check que se
desenha, barra do mês que enche com count-up, cartões raio 16 com sombra suave,
nota de demonstração em verde suave. O QR continua real (BR Code com CRC no servidor);
a grade ilustrativa do mockup nunca entrou no app.

## Direção aprovada
A v2 foi prototipada em mockup estático offline (`~/Storage/Projetos/_mockups/quita/mockup-v2/`,
"mockup v2 Dia claro") e aprovada pelo Edson antes de entrar no app. Landing com hero
"Cobrou. Caiu na conta.", card "Este mês" com barra de simulação rotulada como
demonstração e passos numerados em linha; KPIs e filtros segmentados nas cobranças;
recibo limpo sem serrilha nem carimbo.

## Pagamento: parcelas e parcial (sem mudar a identidade)
Parcelas e "Pagar parte" usam os tokens do Dia claro: verde `#0E6B3C` para pago e
progresso, pílula de estado com ponto ("Paga", "Parcialmente paga", "Aguardando"),
cartões raio 16 e mono para datas e valores secundários. "Pago até agora / Falta" é uma
barra de progresso simples sob o valor. Ajuda curta, de uma linha, junto do campo; cada
tela tem uma ação principal (escolher a parcela e pagar). Recibo por parcela e
comprovante parcial reutilizam o recibo limpo existente, com título e (no PDF) carimbo de texto
("Parcela 1/3", "Parcial").
