# Changelog

## 0.2.0 (2026-12-04)
### Added
- Telas internas redesenhadas a partir de protótipos do Stitch: Configurações (quem recebe, conta, senha, webhook com copiar/mostrar, zona de perigo), Recebidos (período, totais, agrupado por dia), Cadastro (lista de primeiros passos, força da senha, aviso de demonstração) e páginas de erro 403, 404, 419, 429, 500 e 503 no visual do produto.
- Recibo em PDF gerado no servidor (dompdf), exportação CSV dos recebidos (com neutralização de fórmulas de planilha) e duplicar cobrança.
- Alterar nome, e-mail e senha (com senha atual; derruba os outros aparelhos) e apagar a conta (com senha e modal do sistema).
- Cabeçalhos de segurança, proxies confiáveis por `TRUSTED_PROXIES`, e-mail de recuperação de senha com a marca.
- Lista de cobranças no celular com totais 2x2, abas roláveis e botão flutuante.
### Changed
- 56 testes PHPUnit e e2e cobrindo PDF, CSV, apagar conta e as novas telas com axe.

## 0.1.0 (2026-12-04)
### Added
- Cobranças Pix com QR e copia-e-cola (BR Code estático com CRC16), estados aberta, paga e expirada, link público do pagador e recibo HTML.
- Webhook assinado (HMAC-SHA256 com carimbo de tempo), `POST /demo/pago` com token, simulação na interface, idempotência por `event_id`.
- Conferência com resultados casou, valor diferente (aceite com modal), já paga e sem cobrança.
- Login, cadastro e recuperação de senha reais, sem credenciais na interface.
- Modal de confirmação do sistema para ações destrutivas; teste e2e proíbe diálogos nativos.
- Identidade Ficha Marinho e Âmbar (tokens com checagem WCAG AA), logo, favicon, PWA e imagem OG.
- Dockerfile, CI, seed de demonstração.
