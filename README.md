<a id="readme-top"></a>

<div align="center">

<img src="public/brand/mark-light.svg" alt="Quita mark: a payment slip with an amber band and a green check" width="160">

# Quita

**Pix billing with QR code and reconciliation for Brazilian freelancers (MEI).**<br>
Create the charge, show the QR, confirm the amount that arrived matches what you asked for. Local demo: no real money moves.

[Quickstart](#quickstart) · [What it is](#what-it-is) · [How to test](#how-to-test) · [License](#license)

**Language:** English · [Português](README.pt-BR.md)

[![CI](https://github.com/edsoncantuaria/quita/actions/workflows/ci.yml/badge.svg)](https://github.com/edsoncantuaria/quita/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-0A1628.svg)](LICENSE)

</div>

> [!IMPORTANT]
> **Demo only. No real money.** The QR uses a fictional Pix key (`quita-demo-fixture-0000`). No bank, PSP, or account is contacted. "Payments" only happen through a demo button or a signed webhook you send yourself.

## What it is

Quita is a Laravel app for one-off Pix charges. It generates a charge slip with a static EMV BR Code (CRC16-checked) and a public link for the payer. Incoming payment notices (HMAC-signed webhook or OFX/CSV statement import) are reconciled against the expected amount: matched, amount mismatch (held for your decision), or unknown.

What it is not: not a PSP/bank integration, not Open Finance, not a POS, not recurring billing, not an invoicing/tax tool. Full details in [README.pt-BR.md](README.pt-BR.md).

## Quickstart

Requirements: PHP 8.3+, Composer, Node 22+.

```bash
composer install
npm ci && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Expected output (server last line):

```text
INFO  Server running on [http://127.0.0.1:8000].  Press Ctrl+C to stop the server
```

Open `http://127.0.0.1:8000`. Demo account created by the seed (seed/README only, never shown in the UI): `demo@quita.example` / `quita-demo-2026`.

## Run as a demo (Docker)

Production image, port 3000, SQLite in a volume at `/data`:

```sh
docker build -t edsondev-demo-quita .
docker run -d --name edsondev-demo-quita -p 3000:3000 \
  -e QUITA_SEED_DEMO=true -e APP_URL=https://quita.edsondev.com.br -e TRUSTED_PROXIES='*' \
  -e DEMO_RESET_HOURS=6 -m 192m -v quita_data:/data edsondev-demo-quita
```

On the first boot the entrypoint creates the SQLite database, runs the migrations, seeds the demo account
(`DatabaseSeeder`) and generates a random `APP_KEY` persisted in the volume (`/data/app_key.txt`, never committed).
A background loop re-creates the database from the seed every `DEMO_RESET_HOURS` hours (default 6; `0` disables it),
logging each reset to stdout. Health check: `GET /health` (also used by the Docker `HEALTHCHECK`).

Demo credential: `demo@quita.example` / `quita-demo-2026`.

## What it validates

Input/business-rule validations covered by automated tests: charge amount (BRL format, min/max), due date (not in past), required fields/lengths, charge state transitions (open→paid/expired, paid is final, idempotent), signed webhook (HMAC+timestamp, invalid/missing signature/token/payload), payment amount vs expected (mismatch held for decision), OFX/CSV import (format, empty, size/line limits, encoding, duplicate import), and owner-scope/IDOR. Full table: [README.pt-BR.md](README.pt-BR.md#o-que-valida).

## How to test

Same command as CI:

```bash
composer run check
```

Runs `pint --test`, `phpstan analyse` (Larastan level 5) and `php artisan test`. Real output (2026-05-13): `Tests: 92 passed (357 assertions)`.

## License

MIT. See [LICENSE](LICENSE). Author: [Edson Cantuária](https://edsondev.com.br).
