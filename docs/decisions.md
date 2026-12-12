# Decisões

## Referências

- **Código/estrutura (esqueleto):** `laravel/laravel` (skeleton oficial) — disciplina de scripts, layout e testes.
- **Documentação/CI (anatomia):** `thor` (`/home/edson/Storage/Projetos/thor`) — apenas formato de CONTRIBUTING/SECURITY/CI/README; sem copiar texto, marca ou identidade visual.

## O que espelhei do `laravel/laravel`

| Referência (repo) | O que espelhei | Onde no nosso código | Divergência e por quê |
|---|---|---|---|
| `laravel/laravel:composer.json` scripts (`setup`, `dev`, `test`) | Scripts `setup` (install, .env, key:generate, migrate, npm install/build), `dev` e `test` (config:clear + artisan test) como base de DX | `composer.json` (`scripts.setup/dev/test`) | Mantive `post-autoload-dump`/hooks do skeleton e adicionei `check/lint/format/format:check/typecheck` para gate único (o skeleton não traz `check`) |
| `laravel/laravel:composer.json` (`pint` em require-dev, sem ferramenta de estilo extra) | Pint como formatador/lint PHP em `require-dev` | `composer.json` (`require-dev.laravel/pint`, scripts `lint`/`format`) | Adicionei Larastan (`larastan/larastan`) em `require-dev` para análise estática; não há no skeleton, mas é complementar e não conflita |
| `laravel/laravel:phpunit.xml` (suites Unit/Feature, source app, env de teste em memória/array) | Estrutura de suítes Unit+Feature, `source` em `app/`, env de teste com `DB_CONNECTION=sqlite` + `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array` | `phpunit.xml` | Preservamos as mesmas chaves; adicionamos só o que o app já usa (nenhuma chave de serviço externo real) |
| `laravel/laravel:.env.example` (blocos comentados, chaves padrão) | `.env.example` completo e comentado, agrupado por seção (app, DB, sessão, mail, redis, AWS) | `.env.example` | Valores padrão adaptados ao produto (nome Nulva, locale pt_BR, mail log, SQLite) e 2 chaves próprias do produto documentadas (`NULVA_DEMO_TOKEN`, `TRUSTED_PROXIES`) |
| `laravel/laravel:.editorconfig` (utf-8, lf, 4 espaços, yml 2, md sem trim) | Regras de editor idênticas na essência | `.editorconfig` | Arquivo igual ao skeleton (inclui regra de indent 2 para yaml) — sem divergência funcional |
| `laravel/laravel:tests/` (TestCase base + `Feature/` + `Unit/`) | Separação `tests/Feature` e `tests/Unit` com `Tests\TestCase` base | `tests/TestCase.php`, `tests/Feature/*`, `tests/Unit/*` | `TestCase` estende o base do framework (mesmo padrão); adicionamos mais testes de negócio/segurança do que o esqueleto vazio traz |
| `laravel/laravel:app/Http/Controllers/Controller.php` + estrutura `app/` por camadas do framework | Controllers finos, lógica em `app/Services`/`app/Support`, modelos em `app/Models`, rotas só mapeiam para controller | `app/Http/Controllers/*`, `app/Services/*`, `app/Support/*`, `routes/web.php` | Skeleton não traz domínio; criamos `Services/Statement/*` para isolar parsing/matching de extrato (controllers delegam) e mantivemos validação inline nos controllers (Form Requests não eram necessários no tamanho atual) |
| `laravel/laravel` (nomes/pastas padrão do framework, sem lógica em routes) | Nomes e pastas padrão (`app/Http/Controllers`, `app/Models`, `app/Services`, `database/migrations`, `resources/views`, `routes/web.php`) e rotas declarativas | estrutura em `app/`, `routes/web.php` | Nenhuma rota com closure de negócio; rotas só apontam para controllers/views. Divergência: adicionamos `app/Services/Statement/` por domínio (extensão, não violação da convenção) |

## Decisões do produto

- **Stack:** Laravel 13 + Blade + Alpine.js + Tailwind v4 + SQLite. Server-rendered, simples de rodar localmente, sem SPA separada.
- **Dinheiro real:** não. BR Code estático com chave Pix fictícia; "pagamento" só por simulação ou webhook assinado enviado pelo próprio usuário.
- **Conferência:** por valor/txid/nome com prévia e confirmação; não é Open Finance nem conexão bancária.
- **Segurança:** webhook HMAC-SHA256 com tolerância de tempo; rate limit em rotas sensíveis; autorização por dono (IDOR coberto por teste); cabeçalhos de segurança.
