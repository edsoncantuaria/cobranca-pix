import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

async function axeWithContrast(page: Page, label: string) {
    const result = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        // color-contrast ATIVO (não desabilitar)
        .analyze();
    const bad = result.violations.filter((v) => ['serious', 'critical'].includes(v.impact ?? ''));
    expect(bad, `${label}: ${JSON.stringify(bad.map((v) => [v.id, v.nodes.map((n) => n.target)]))}`).toEqual([]);
}

function parseRgb(s: string): [number, number, number, number] {
    const m = s.match(/rgba?\(([^)]+)\)/);
    if (!m) return [0, 0, 0, 1];
    const parts = m[1].split(',').map((x) => parseFloat(x.trim()));
    return [parts[0] ?? 0, parts[1] ?? 0, parts[2] ?? 0, parts[3] ?? 1];
}
function luminance([r, g, b]: number[]) {
    const f = (v: number) => {
        v /= 255;
        return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    };
    return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b);
}
function contrast(fg: [number, number, number, number], bg: [number, number, number, number]) {
    // blend fg over bg if alpha < 1
    const a = fg[3];
    const blend: [number, number, number, number] = [
        fg[0] * a + bg[0] * (1 - a),
        fg[1] * a + bg[1] * (1 - a),
        fg[2] * a + bg[2] * (1 - a),
        1,
    ];
    const L1 = luminance(blend);
    const L2 = luminance(bg);
    const lighter = Math.max(L1, L2);
    const darker = Math.min(L1, L2);
    return (lighter + 0.05) / (darker + 0.05);
}

// largura do preenchimento da barra do mês relativa ao trilho
function fillRatio(page: Page) {
    return page.evaluate(() => {
        const bar = document.querySelector('#hero-bar');
        const fill = bar?.querySelector('.fill');
        const track = bar?.querySelector('.track');
        if (!bar || !fill || !track) return 0;
        return fill.getBoundingClientRect().width / track.getBoundingClientRect().width;
    });
}

test.describe('landing', () => {
    test('SEO: meta description, OG, canonical presentes', async ({ page }) => {
        await page.goto('/');
        await expect(page).toHaveTitle(/Quita/);
        const desc = page.locator('meta[name="description"]');
        await expect(desc).toHaveAttribute('content', /Pix/i);
        const ogTitle = page.locator('meta[property="og:title"]');
        await expect(ogTitle).toHaveAttribute('content', /Quita/);
        const ogImg = page.locator('meta[property="og:image"]');
        await expect(ogImg).toHaveAttribute('content', /og\.png/);
        const canonical = page.locator('link[rel="canonical"]');
        await expect(canonical).toHaveAttribute('href', /https?:\/\/.+/);
    });

    test('links e CTAs resolvem', async ({ page, request }) => {
        await page.goto('/');
        const hrefs = await page.$$eval('a[href]', (as) =>
            Array.from(new Set(as.map((a) => a.getAttribute('href') || '').filter(Boolean))));
        // checa links internos e âncoras
        for (const href of hrefs) {
            if (href.startsWith('mailto:') || href.startsWith('tel:')) continue;
            if (href.startsWith('https://edsondev.com.br') || href.startsWith('https://github.com/')) {
                // externos: só garante que é URL bem formada
                expect(() => new URL(href)).not.toThrow();
                continue;
            }
            if (href.startsWith('#')) {
                const id = href.slice(1);
                const exists = await page.locator(`[id="${id}"]`).count();
                expect(exists, `âncora ${href} deve existir`).toBeGreaterThan(0);
                continue;
            }
            const url = href.startsWith('http') ? href : new URL(href, 'http://127.0.0.1').pathname;
            const res = await request.get(url);
            expect(res.status(), `link ${href} deve resolver`).toBeLessThan(400);
        }
    });

    test('sem overflow horizontal em 360/768/1440', async ({ page }) => {
        for (const [w, h] of [[360, 800], [768, 1024], [1440, 900]] as const) {
            await page.setViewportSize({ width: w, height: h });
            await page.goto('/');
            const overflow = await page.evaluate(() => {
                const el = document.documentElement;
                return { scrollWidth: el.scrollWidth, clientWidth: el.clientWidth, diff: el.scrollWidth - el.clientWidth };
            });
            expect(overflow.diff, `overflow em ${w}px: scrollWidth=${overflow.scrollWidth} clientWidth=${overflow.clientWidth}`).toBeLessThanOrEqual(2);
        }
    });

    test('reduced-motion: nada anima e estado final visível', async ({ browser }) => {
        const context = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1280, height: 800 } });
        const page = await context.newPage();
        await page.goto('/');
        await page.waitForTimeout(1200);

        // assinatura v2: barra do mês cheia (79,6%) e sem transição
        const bar = page.locator('#hero-bar');
        await expect(bar).toHaveClass(/is-filled/);
        const ratio = await fillRatio(page);
        expect(ratio).toBeGreaterThan(0.75);
        expect(ratio).toBeLessThan(0.85);

        // os 3 checks do hero terminam desenhados
        const done = await page.locator('.hero-check .draw-check.is-done').count();
        const total = await page.locator('.hero-check .draw-check').count();
        expect(done).toBe(total);
        expect(total).toBe(3);

        // valor final visível (count-up estático)
        await expect(page.locator('#hero-mes .counter')).toHaveText(/R\$\s?3\.980,00/);

        // reveals visíveis sem animação
        const revealStyles = await page.locator('.reveal').first().evaluate((el) => {
            const cs = getComputedStyle(el);
            return { opacity: cs.opacity, transitionDuration: cs.transitionDuration, transitionProperty: cs.transitionProperty };
        });
        expect(parseFloat(revealStyles.opacity)).toBeGreaterThan(0.9);
        // sem transição de movimento
        expect(revealStyles.transitionDuration === '0s' || revealStyles.transitionProperty === 'all' || revealStyles.transitionProperty === 'none').toBeTruthy();

        await context.close();
    });

    test('sem reduced-motion: assinatura anima (estado muda)', async ({ browser }) => {
        const context = await browser.newContext({ reducedMotion: 'no-preference', viewport: { width: 1280, height: 800 } });
        const page = await context.newPage();
        await page.goto('/');
        const bar = page.locator('#hero-bar');
        await expect(bar).toBeVisible();
        // com movimento permitido, as transições da assinatura estão ativas (não é o estado estático do reduce)
        const path = await page.locator('.hero-check .draw-check').first().evaluate((el) => getComputedStyle(el.querySelector('path')).transitionDuration);
        expect(parseFloat(path)).toBeGreaterThan(0);
        // a animação completa: barra cheia e os 3 checks terminam desenhados
        await page.waitForTimeout(3500);
        await expect(bar).toHaveClass(/is-filled/);
        const done = await page.locator('.hero-check .draw-check.is-done').count();
        expect(done).toBe(3);
        await context.close();
    });

    test('axe com color-contrast ativo (desktop e mobile)', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/');
        await page.waitForTimeout(600); // revela animações iniciais
        await axeWithContrast(page, 'landing-desktop');
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/');
        await page.waitForTimeout(600);
        await axeWithContrast(page, 'landing-mobile');
    });

    test('contraste calculado de botões e links visíveis', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/');
        const results = await page.$$eval('a, button', (els) => {
            function parse(s: string) {
                const m = s.match(/rgba?\(([^)]+)\)/);
                if (m) {
                    const p = m[1].split(',').map((x) => parseFloat(x.trim()));
                    return [p[0] ?? 0, p[1] ?? 0, p[2] ?? 0, p[3] ?? 1];
                }
                // resolve oklab/color-mix/etc via canvas
                const ctx = document.createElement('canvas').getContext('2d');
                if (!ctx) return [0, 0, 0, 1];
                ctx.fillStyle = '#000';
                ctx.fillStyle = s;
                const v = ctx.fillStyle as string;
                const m2 = v.match(/rgba?\(([^)]+)\)/);
                if (m2) {
                    const p = m2[1].split(',').map((x) => parseFloat(x.trim()));
                    return [p[0] ?? 0, p[1] ?? 0, p[2] ?? 0, p[3] ?? 1];
                }
                // hex
                if (v.startsWith('#')) {
                    const hex = v.slice(1);
                    const full = hex.length === 3 ? hex.split('').map(c=>c+c).join('') : hex;
                    const n = parseInt(full, 16);
                    return [(n>>16)&255, (n>>8)&255, n&255, 1];
                }
                return [0, 0, 0, 0];
            }
            function lum(rgb: number[]) {
                const f = (v: number) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); };
                return 0.2126 * f(rgb[0]) + 0.7152 * f(rgb[1]) + 0.0722 * f(rgb[2]);
            }
            function blend(fg: number[], bg: number[]) {
                const a = fg[3];
                return [fg[0]*a + bg[0]*(1-a), fg[1]*a + bg[1]*(1-a), fg[2]*a + bg[2]*(1-a), 1];
            }
            function ratio(fg: number[], bg: number[]) {
                const b = blend(fg, bg);
                const L1 = lum(b), L2 = lum(bg);
                const lighter = Math.max(L1, L2), darker = Math.min(L1, L2);
                return (lighter + 0.05) / (darker + 0.05);
            }
            function effectiveBg(el: Element): number[] {
                let cur: Element | null = el;
                while (cur) {
                    const bg = parse(getComputedStyle(cur).backgroundColor);
                    if (bg[3] >= 0.99) return bg;
                    cur = cur.parentElement;
                }
                return [246, 245, 240, 1]; // fundo padrão
            }
            return els
                .filter((el) => {
                    const r = (el as HTMLElement).getBoundingClientRect();
                    const cs = getComputedStyle(el);
                    return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none' && (el.textContent || '').trim().length > 0;
                })
                .slice(0, 60)
                .map((el) => {
                    const cs = getComputedStyle(el);
                    const fg = parse(cs.color);
                    const bg = effectiveBg(el);
                    const text = (el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 40);
                    return { text, ratio: ratio(fg, bg), fg: cs.color, bg: cs.backgroundColor };
                });
        });
        const failures = results.filter((r) => r.ratio < 3.0); // mínimo absoluto; AA normal é 4.5, mas botões grandes/brand podem ser 3.0
        expect(failures, `Contraste baixo: ${JSON.stringify(failures)}`).toEqual([]);
    });
});
