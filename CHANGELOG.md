# Changelog

## 0.1.0 (2026-12-04)
### Added
- Cobranças Pix com QR e copia-e-cola (BR Code estático com CRC16), estados aberta, paga e expirada, link público do pagador e recibo HTML.
- Webhook assinado (HMAC-SHA256 com carimbo de tempo), `POST /demo/pago` com token, simulação na interface, idempotência por `event_id`.
- Conferência com resultados casou, valor diferente (aceite com modal), já paga e sem cobrança.
- Login, cadastro e recuperação de senha reais, sem credenciais na interface.
- Modal de confirmação do sistema para ações destrutivas; teste e2e proíbe diálogos nativos.
- Identidade Ficha Marinho e Âmbar (tokens com checagem WCAG AA), logo, favicon, PWA e imagem OG.
- Dockerfile, CI, seed de demonstração.
