# Relatório de verificação: v0.2.0

Data: 2026-12-04. Medido nesta máquina (Linux, PHP 8.5.4, Node 24, Google Chrome local, Docker).

## 1. Automatizado
| Verificação | Resultado | Comando |
|---|---|---|
| PHPUnit (conta, senha, apagar conta, CSV, PDF, duplicar, páginas de erro, cabeçalhos, BR Code e CRC, dinheiro, transições de status, auth, recuperação de senha, fluxo de cobrança, isolamento entre usuários, webhook HMAC, idempotência, diferença e aceite, demo token, link público e recibo) | **56 testes, 240 asserções, todos passam** | `php artisan test` |
| Estilo (Pint) | 0 violações | `vendor/bin/pint --test` |
| Análise estática (Larastan nível 5) | 0 erros | `vendor/bin/phpstan analyse` |
| Tokens WCAG AA, CSS sincronizado, textos (sem emoji, sem diálogo nativo, sem menção a IA) | OK | `npm run check` |
| Playwright e2e + axe (WCAG 2.1 A/AA) | **4 testes passam**: jornada completa com modais, webhook/demo por HTTP, 14 telas e estados no desktop e 4 no mobile, todos sem violação séria ou crítica | `npx playwright test` |

## 2. Lighthouse mobile (servidor local, páginas públicas)
| Tela | Desempenho | Acessibilidade | Boas práticas | SEO |
|---|---:|---:|---:|---:|
| Landing | 94 | 100 | 100 | 100 |
| Entrar | 100 | 100 | 100 | 100 |
| Criar conta | 100 | 100 | 100 | 100 |

## 3. Container (limites da VPS de demos)
Imagem de 227 MB, executada com `--memory=192m --memory-swap=192m --cpus=0.25 --pids-limit=100 --read-only --cap-drop=ALL`.
- `/up` responde 200.
- Carga: **600 requisições** (`/`, `/entrar`, `/criar-conta`, 4 em paralelo): 600 respostas 200, 0 falhas.
- `docker stats`: 49,8 MiB de 192 MiB (25,9%); pico (`memory.peak`): 58.339.328 bytes (**55,6 MiB**).

## 4. Capturas
Em `docs/img/` (geradas pelo e2e): landing, login, cadastro, recuperação, cobranças, nova cobrança, ficha, conferência, recebidos, configurações, modal de confirmação, recibo e versões mobile.

## Limites conhecidos
Ver [revisao.md](revisao.md): chave Pix fictícia, sem PSP real, Lighthouse só nas páginas públicas.
