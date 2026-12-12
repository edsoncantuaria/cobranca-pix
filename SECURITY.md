# Política de segurança

## Versões suportadas

O Nulva é uma demonstração open source. Correções de segurança são avaliadas na branch `main`.

## Reportando uma vulnerabilidade

**Não abra issue pública para vulnerabilidade.**

Envie um e-mail para [edson@edson.dev.br](mailto:edson@edson.dev.br) com:

- descrição do problema e impacto;
- passos para reproduzir (ou prova de conceito mínima);
- versão/commit afetado;
- se possível, sugestão de correção.

Você receberá uma confirmação em até 7 dias úteis. Se a falha for confirmada, a correção será preparada e publicada antes da divulgação pública.

## Escopo e limites

- Este projeto é uma **demonstração**: não processa dinheiro real, não integra com PSP/banco e usa chave Pix fictícia.
- Segredos (`.env`, `APP_KEY`, tokens de webhook/demo) não devem ser commitados.
- Em produção real, configure `APP_KEY`, `TRUSTED_PROXIES`, HTTPS e um token forte em `NULVA_DEMO_TOKEN` (ou desative a demo).
- Relatos sobre dependências upstream devem ser encaminhados também aos mantenedores originais.
