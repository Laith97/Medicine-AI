import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const PASSWORD = 'Password123!';
const ACCOUNTS = {
  guest: null,
  doctor: 'e2e-doctor@medcura.test',
  patient: 'e2e-patient@medcura.test',
  admin: 'e2e-superadmin@medcura.test',
  hospital_admin: 'e2e-hospital@medcura.test',
} as const;

type Role = keyof typeof ACCOUNTS;
type RouteEntry = { uri: string; name: string | null; action: string };

function staticRoutes(): RouteEntry[] {
  const raw = execFileSync('php', ['artisan', 'route:list', '--json'], {
    cwd: process.cwd(),
    encoding: 'utf8',
    maxBuffer: 20 * 1024 * 1024,
  });
  const all = JSON.parse(raw) as Array<{
    method: string;
    uri: string;
    name: string | null;
    action: string;
  }>;
  const unsafe = /^(test|debug|api\/|storage|up$|pusher-auth|register|reset-password|verify-email|sanctum)/i;
  return all
    .filter((r) => r.method.split('|').includes('GET') && !r.uri.includes('{'))
    .filter((r) => !unsafe.test(r.uri) && !r.uri.includes('/test-') && !r.uri.includes('/debug'))
    .map((r) => ({ uri: '/' + r.uri.replace(/^\//, ''), name: r.name, action: r.action }));
}

const ROUTES = staticRoutes();

async function login(page: import('@playwright/test').Page, email: string, path = '/login') {
  await page.goto(path, { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', PASSWORD);
  await Promise.all([
    page.waitForURL((url) => !url.pathname.endsWith('/login'), { timeout: 60_000 }),
    page.click('button[type="submit"]'),
  ]);
}

for (const role of Object.keys(ACCOUNTS) as Role[]) {
  const email = ACCOUNTS[role];

  test(`${role}: all static GET routes return no 5xx`, async ({ page }) => {
    test.setTimeout(900_000);
    if (email) await login(page, email, role === 'admin' ? '/admin/login' : '/login');

    const failures: string[] = [];
    // php artisan serve is single-threaded, so issue requests sequentially.
    for (const r of ROUTES) {
      const res = await page.request.get(r.uri, { maxRedirects: 0, timeout: 60_000 });
      if (res.status() >= 500) {
        const body = (await res.text()).slice(0, 300).replace(/\s+/g, ' ');
        failures.push(`${res.status()} ${r.uri} [${r.name ?? 'unnamed'}] :: ${body}`);
      }
    }
    console.log(`[${role}] checked ${ROUTES.length} static GET routes; 5xx: ${failures.length}`);
    if (failures.length) console.log(failures.join('\n'));
    expect(failures, `5xx errors for role ${role}`).toEqual([]);
  });
}

test('public landing and auth pages render without JS errors', async ({ page }) => {
  test.setTimeout(180_000);
  const errors: string[] = [];
  page.on('pageerror', (e) => errors.push(e.message));
  for (const uri of ['/', '/login', '/register', '/about', '/contact', '/forgot-password']) {
    const res = await page.goto(uri, { waitUntil: 'domcontentloaded' });
    expect(res?.status(), uri).toBe(200);
    await expect(page.locator('body')).not.toContainText('Whoops, something went wrong');
  }
  expect(errors).toEqual([]);
});

test('doctor dashboard renders without JS errors', async ({ page }) => {
  test.setTimeout(180_000);
  const errors: string[] = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await login(page, 'e2e-doctor@medcura.test');
  await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('body')).not.toContainText('Whoops, something went wrong');
  expect(errors).toEqual([]);
});

test('invalid login shows validation error', async ({ page }) => {
  test.setTimeout(120_000);
  await page.goto('/login', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', 'no-such-user@medcura.test');
  await page.fill('input[name="password"]', 'wrong-password');
  await page.click('button[type="submit"]');
  await expect(page.locator('body')).toContainText(/these credentials|invalid|does not match/i);
});
