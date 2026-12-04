import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';

const SEED = { email: 'demo@quita.example', password: 'quita-demo-2026' };
const shots = 'docs/img';
fs.mkdirSync(shots, { recursive: true });

function guardNativeDialogs(page: Page) {
    page.on('dialog', async (d) => {
        await d.dismiss();
        throw new Error(`Diálogo nativo proibido: ${d.type()} "${d.message()}"`);
    });
}

async function login(page: Page) {
    await page.goto('/entrar');
    await page.getByLabel('E-mail').fill(SEED.email);
    await page.getByLabel('Senha').fill(SEED.password);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/cobrancas$/);
}

async function axe(page: Page, label: string) {
    await page.waitForTimeout(350);
    const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    const serious = result.violations.filter((v) => ['serious', 'critical'].includes(v.impact ?? ''));
    expect(serious, `${label}: ${JSON.stringify(serious.map((v) => [v.id, v.nodes.map((n) => n.target)]))}`).toEqual([]);
}

test('jornada completa: cadastro, cobrança, QR, diferença aceita, quitação e recibo', async ({ page, context }) => {
    guardNativeDialogs(page);
    await context.grantPermissions(['clipboard-read', 'clipboard-write']);

    await page.goto('/criar-conta');
    const email = `e2e${Date.now()}@exemplo.com`;
    await page.getByLabel('Nome de quem recebe').fill('Marina Design');
    await page.getByLabel('Seu nome', { exact: true }).fill('Marina Costa');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill('senha12345');
    await page.getByLabel('Repita a senha').fill('senha12345');
    await expect(page.getByText('✓ mínimo 8 caracteres')).toBeVisible();
    await page.getByRole('button', { name: 'Criar conta' }).click();
    await expect(page).toHaveURL(/\/criar-conta$/); // sem o aviso de demonstração não avança
    await page.getByLabel('Senha', { exact: true }).fill('senha12345');
    await page.getByLabel('Repita a senha').fill('senha12345');
    await page.getByLabel(/Entendo que é uma demonstração/).check();
    await page.getByRole('button', { name: 'Criar conta' }).click();
    await expect(page).toHaveURL(/\/cobrancas\/nova$/);

    // Prévia ao vivo
    await page.getByLabel('Valor da cobrança').fill('1.250,50');
    await page.getByLabel('Descrição').fill('Identidade visual');
    await page.getByLabel('Nome do pagador').fill('Bruno Tavares');
    await expect(page.getByText('R$ 1.250,50').first()).toBeVisible();
    await expect(page.getByText('Identidade visual').first()).toBeVisible();
    await page.getByRole('button', { name: 'Amanhã' }).click();
    await page.getByRole('button', { name: 'Gerar ficha' }).click();

    await expect(page.getByRole('heading', { name: /Cobrança QT-0001/ })).toBeVisible();
    await expect(page.getByText('Aguardando pagamento').first()).toBeVisible();
    await expect(page.getByRole('img', { name: /QR Code da cobrança QT-0001/ })).toBeVisible();
    const payload = await page.locator('[id^="payload-"]').innerText();
    expect(payload).toMatch(/^000201.*6304[0-9A-F]{4}$/);

    await page.getByRole('button', { name: 'Copiar código' }).click();
    await expect(page.getByRole('button', { name: 'Código copiado' })).toBeVisible();
    expect(await page.evaluate(() => navigator.clipboard.readText())).toBe(payload);

    // Pagamento de valor diferente fica pendente
    await page.getByRole('button', { name: 'Pagar valor diferente' }).click();
    await expect(page.getByText('Aguardando pagamento').first()).toBeVisible();
    await page.goto('/conferencia');
    await expect(page.getByText(/Valor diferente do esperado/)).toBeVisible();
    await page.getByRole('button', { name: 'Aceitar diferença' }).click();
    const dialog = page.getByRole('alertdialog');
    await expect(dialog).toBeVisible();
    await dialog.getByRole('button', { name: 'Cancelar' }).click();
    await expect(dialog).toBeHidden();
    await page.getByRole('button', { name: 'Aceitar diferença' }).click();
    await page.getByRole('alertdialog').getByRole('button', { name: 'Aceitar diferença' }).click();
    await expect(page.getByText('Diferença aceita').first()).toBeVisible();

    await page.goto('/cobrancas');
    await expect(page.getByText('Paga', { exact: true }).first()).toBeVisible();
    await page.getByRole('link', { name: /Abrir ficha/ }).first().click();
    await expect(page.getByText('Quitado').first()).toBeVisible();

    // Recibo público
    await page.getByRole('link', { name: /Abrir recibo/ }).click().catch(() => {});
    const receipt = page.url().includes('/recibo') ? page : await context.newPage();
    if (receipt !== page) {
        await page.goto('/recebidos');
        const href = await page.getByRole('link', { name: /Recibo/ }).first().getAttribute('href');
        await receipt.goto(href!);
    }
    await expect(receipt.getByText('Recibo de pagamento')).toBeVisible();
    await expect(receipt.getByText('Recibo de demonstração')).toBeVisible();

    // Nova cobrança e exclusão com modal do sistema
    await page.goto('/cobrancas/nova');
    await page.getByLabel('Valor da cobrança').fill('30');
    await page.getByLabel('Descrição').fill('Teste de exclusão');
    await page.getByLabel('Nome do pagador').fill('Fulano');
    await page.getByRole('button', { name: 'Gerar ficha' }).click();
    await page.getByRole('button', { name: 'Apagar cobrança' }).click();
    await expect(page.getByRole('alertdialog')).toContainText('Isto não pode ser desfeito');
    await page.keyboard.press('Escape');
    await expect(page.getByRole('alertdialog')).toBeHidden();
    await page.getByRole('button', { name: 'Apagar cobrança' }).click();
    await page.getByRole('alertdialog').getByRole('button', { name: 'Apagar cobrança' }).click();
    await expect(page).toHaveURL(/\/cobrancas$/);
    await expect(page.getByText(/apagada/)).toBeVisible();

    // Recibo em PDF e CSV
    await page.goto('/recebidos');
    const [pdf] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name: /PDF de QT-0001/ }).click()]);
    expect(pdf.suggestedFilename()).toBe('recibo-QT-0001.pdf');
    const [csv] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name: 'Exportar CSV' }).click()]);
    expect(csv.suggestedFilename()).toMatch(/^quita-recebidos-mes-\d{8}\.csv$/);

    // Duplicar
    await page.goto('/cobrancas');
    await page.getByRole('link', { name: /Abrir ficha QT-0001/ }).click();
    await page.getByRole('button', { name: 'Duplicar' }).click();
    await expect(page.getByRole('heading', { name: /Cobrança QT-0003/ })).toBeVisible();

    // Configurações: conta, senha errada, apagar conta com modal
    await page.goto('/configuracoes');
    await page.getByLabel('Nome do recebedor').fill('Marina Studio');
    await page.getByRole('button', { name: 'Salvar', exact: true }).click();
    await expect(page.getByText(/Dados do recebedor salvos/)).toBeVisible();
    await page.getByLabel('Senha atual').fill('errada123');
    await page.getByLabel('Nova senha', { exact: true }).fill('outrasenha9');
    await page.getByLabel('Repetir nova senha').fill('outrasenha9');
    await page.getByRole('button', { name: 'Alterar senha' }).click();
    await expect(page.getByText('A senha atual não confere.')).toBeVisible();

    await page.getByLabel('Digite sua senha para confirmar').fill('senha12345');
    await page.locator('#conteudo').getByRole('button', { name: 'Apagar minha conta' }).click();
    await expect(page.getByRole('alertdialog')).toContainText('Apagar sua conta para sempre?');
    await page.getByRole('alertdialog').getByRole('button', { name: 'Cancelar' }).click();
    await expect(page.getByRole('alertdialog')).toBeHidden();
    await page.locator('#conteudo').getByRole('button', { name: 'Apagar minha conta' }).click();
    await page.getByRole('alertdialog').getByRole('button', { name: 'Apagar minha conta' }).click();
    await expect(page).toHaveURL(/\/$/);
    await expect(page.getByText(/Conta apagada/)).toBeVisible();
    await page.goto('/entrar');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha').fill('senha12345');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page.getByText('E-mail ou senha incorretos.')).toBeVisible();
});

test('webhook assinado e endpoint demo via HTTP', async ({ page, request }) => {
    await login(page);
    await page.getByRole('link', { name: /Abrir ficha/ }).first().click();
    const txid = (await page.locator('[id^="payload-"]').innerText()).match(/QUITA[A-Z0-9]{20}/)![0];
    const res = await request.post('/demo/pago', { headers: { 'X-Demo-Token': 'e2e-token' }, data: { txid } });
    expect(res.status()).toBe(200);
    expect((await res.json()).result).toBe('casou');
    const bad = await request.post('/demo/pago', { headers: { 'X-Demo-Token': 'x' }, data: { txid } });
    expect(bad.status()).toBe(401);
});

test('acessibilidade (axe) e capturas das telas, desktop', async ({ page }) => {
    guardNativeDialogs(page);
    await page.setViewportSize({ width: 1440, height: 900 });
    const pages: [string, string][] = [['/', 'landing'], ['/entrar', 'login'], ['/criar-conta', 'registro'], ['/recuperar-acesso', 'recuperar'], ['/redefinir-senha/token-de-exemplo?email=a@b.com', 'redefinir'], ['/pagina-que-nao-existe', 'erro-404']];
    for (const [url, name] of pages) {
        await page.goto(url);
        await axe(page, name);
        await page.screenshot({ path: `${shots}/${name}.png`, fullPage: name === 'landing' });
    }
    await login(page);
    const internal: [string, string][] = [['/cobrancas', 'cobrancas'], ['/cobrancas/nova', 'nova-cobranca'], ['/conferencia', 'conferencia'], ['/recebidos', 'recebidos'], ['/recebidos?periodo=tudo', 'recebidos-tudo'], ['/configuracoes', 'configuracoes']];
    for (const [url, name] of internal) {
        await page.goto(url);
        await axe(page, name);
        await page.screenshot({ path: `${shots}/${name}.png`, fullPage: true });
    }
    await page.goto('/cobrancas?filtro=abertas');
    await page.getByRole('link', { name: /Abrir ficha/ }).first().click();
    await axe(page, 'ficha-aberta');
    await page.screenshot({ path: `${shots}/ficha-aberta.png`, fullPage: true });

    await page.getByRole('button', { name: 'Apagar cobrança' }).click();
    await expect(page.getByRole('alertdialog')).toBeVisible();
    await axe(page, 'modal-confirmacao');
    await page.screenshot({ path: `${shots}/modal-confirmacao.png` });
    await page.keyboard.press('Escape');

    await page.goto('/recebidos');
    const receiptHref = await page.getByRole('link', { name: /Recibo/ }).first().getAttribute('href');
    await page.goto(receiptHref!);
    await axe(page, 'recibo');
    await page.screenshot({ path: `${shots}/recibo.png`, fullPage: true });
    await page.goto(receiptHref!.replace('/recibo', ''));
    await axe(page, 'ficha-publica-paga');
});

test('mobile: telas principais sem estouro horizontal e com axe', async ({ browser }) => {
    const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, locale: 'pt-BR', isMobile: true });
    const page = await ctx.newPage();
    guardNativeDialogs(page);
    await page.goto('/');
    await page.screenshot({ path: `${shots}/mobile-landing.png`, fullPage: true });
    await login(page);
    for (const [url, name] of [['/cobrancas', 'mobile-cobrancas'], ['/cobrancas/nova', 'mobile-nova'], ['/conferencia', 'mobile-conferencia']] as const) {
        await page.goto(url);
        await axe(page, name);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, `${name} estoura na horizontal`).toBeLessThanOrEqual(1);
        await page.screenshot({ path: `${shots}/${name}.png`, fullPage: true });
    }
    await page.goto('/cobrancas?filtro=abertas');
    await page.getByRole('link', { name: /QT-/ }).first().click();
    await axe(page, 'mobile-ficha');
    await page.screenshot({ path: `${shots}/mobile-ficha.png`, fullPage: true });
    await ctx.close();
});
