# Identidade: Ficha Marinho e Âmbar

Produto de cobrança Pix. A ideia é a **ficha de cobrança impressa**: folha branca, tinta marinho, faixa âmbar como carimbo de estado e picote tracejado separando o que se lê (valor, QR) do que se copia (código).

## Por que não repete os outros produtos
| Produto | Identidade | Quita |
|---|---|---|
| POS | papel térmico, tinta e terracota, IBM Plex | marinho + âmbar, Outfit + Space Mono |
| Brio | próprio | não reaproveita |
| AestheticFlow | branco e rosa | sem rosa |
| edsondev | Instrument Sans e verde | sem Instrument Sans |

## Tokens (`design/tokens.json` → `npm run tokens`)
Fundo `#F6F5F0`, folha `#FFFFFF`, tinta `#0A1628`, âmbar `#FFCD00` (só estado "aguardando", nunca como cor de texto sobre claro), verde `#0F7A4A` (só pago), vermelho `#A11D1D` (vencida). 15 pares verificados em WCAG AA pelo script (falha a build se algum cair abaixo de 4,5:1). Somente tema claro nesta versão.

## Nome
"Quita" lê igual em português (quitar uma dívida) e em inglês (soa como "quit-a"), sem sentido negativo; marca curta e sem colisão com o vocabulário Pix.

## Logo
Ficha com faixa âmbar, picote e visto verde de "quitado". SVG claro, escuro e mono, favicon, ícones PWA (192, 512, maskable), apple-touch e imagem OG, gerados por `npm run logo` (`scripts/gen-logo.mjs`). Não usa o logotipo oficial do Pix nem de bancos.

## Processo no Stitch
Projeto "Quita · Cobrança Pix com QR e conferência". Três sistemas de design foram gerados e comparados na mesma tela (ficha de cobrança):

| Opção | Resultado |
|---|---|
| **A · Ficha Marinho e Âmbar** (Outfit, Space Mono) | **Escolhida.** Hierarquia clara (valor enorme, faixa de estado, picote), contraste alto, identidade distante do POS |
| B · Grafite e Lima (escuro, Sora) | Bonita, mas lima sobre grafite lembra painel genérico de cripto/dev e contradiz a metáfora de papel |
| C · Cobalto Papel (Bricolage, Work Sans) | Limpa, porém o QR e o valor perdem peso no cartão arredondado; menos memorável |

Telas prototipadas e validadas no sistema A: ficha aguardando, ficha paga (carimbo "Quitado" + bloco de conferência), nova cobrança com pré-visualização, lista de cobranças, conferência, ficha mobile, login e landing. Ajustes feitos ao implementar, por validação do orquestrador: landing com tipografia muito maior e composição própria (o protótipo do Stitch veio tímido e em caixas), recibo e estados de erro desenhados direto no código.

Telas sem protótipo próprio no Stitch (feitas no código com o mesmo sistema): cadastro, recuperação e redefinição de senha (variações do login), recebidos, configurações, recibo público.
