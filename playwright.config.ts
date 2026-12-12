import { defineConfig } from '@playwright/test';

const port = 18031;

export default defineConfig({
    testDir: './e2e',
    timeout: 60_000,
    retries: 0,
    workers: 1,
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        channel: 'chrome',
        headless: true,
        locale: 'pt-BR',
        timezoneId: 'America/Sao_Paulo',
    },
    webServer: {
        command: `rm -f database/e2e.sqlite && touch database/e2e.sqlite && php artisan migrate:fresh --seed --force && php artisan serve --host=127.0.0.1 --port=${port}`,
        env: { DB_CONNECTION: 'sqlite', DB_DATABASE: 'database/e2e.sqlite', NULVA_DEMO_TOKEN: 'e2e-token', APP_ENV: 'local', MAIL_MAILER: 'log', SESSION_DRIVER: 'file', CACHE_STORE: 'file' },
        url: `http://127.0.0.1:${port}/up`,
        reuseExistingServer: false,
        timeout: 90_000,
    },
});
