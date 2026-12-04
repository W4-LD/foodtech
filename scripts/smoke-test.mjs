#!/usr/bin/env node
/**
 * End-to-end API smoke test for every phase (1–11).
 * Runs against a live server with the seeded dev accounts and starter catalog.
 * It creates test data (users, categories, orders…) and restores the stock
 * levels it changes, so it can be run repeatedly.
 *
 *   npm run test:smoke                    (default http://localhost:4000/api)
 *   API_URL=http://host/api npm run test:smoke
 *   npm run test:smoke -- --rate-limit    (also checks login rate limiting; run last,
 *                                          it locks out your IP for 15 minutes)
 */
const API = process.env.API_URL ?? 'http://localhost:4000/api';
const PASSWORD = process.env.SEED_DEV_PASSWORD || 'FoodTech#Dev2026';
const CHECK_RATE_LIMIT = process.argv.includes('--rate-limit');

let passed = 0;
let failed = 0;

/** Tiny cookie jar per simulated browser. */
function client() {
  let cookie = '';
  return {
    get cookie() {
      return cookie;
    },
    set cookie(v) {
      cookie = v;
    },
    async req(method, path, body, { raw, headers = {} } = {}) {
      const res = await fetch(API + path, {
        method,
        headers: {
          ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
          ...(cookie ? { Cookie: cookie } : {}),
          ...headers,
        },
        body: raw ?? (body !== undefined ? JSON.stringify(body) : undefined),
      });
      const setCookie = res.headers.get('set-cookie');
      if (setCookie) {
        const pair = setCookie.split(';')[0];
        cookie = pair.endsWith('=') ? '' : pair;
      }
      const json = await res.json().catch(() => null);
      return { status: res.status, json, setCookie };
    },
  };
}

function check(name, condition, detail = '') {
  if (condition) {
    passed++;
    console.log(`  \x1b[32m✓\x1b[0m ${name}`);
  } else {
    failed++;
    console.log(`  \x1b[31m✗ ${name}\x1b[0m ${detail}`);
  }
}

function noLeaks(json) {
  const s = JSON.stringify(json ?? {});
  return !s.includes('passwordHash') && !s.includes('password_hash') && !s.includes('stack') && !s.includes('at ');
}

async function section(title, fn) {
  console.log(`\n${title}`);
  await fn();
}

await section('Health & error format', async () => {
  const c = client();
  const h = await c.req('GET', '/health');
  check('GET /health → 200', h.status === 200 && h.json?.success === true);
  const nf = await c.req('GET', '/does-not-exist');
  check('unknown endpoint → 404 JSON', nf.status === 404 && nf.json?.success === false && typeof nf.json.message === 'string');
  const bad = await c.req('POST', '/auth/login', undefined, { raw: '{"email":' });
  check('malformed JSON → 400 JSON (no stack trace)', bad.status === 400 && bad.json?.success === false && noLeaks(bad.json));
});

const email = `smoke.${Date.now()}@example.com`;
const newPassword = 'Smoke#Test123';

await section('Registration', async () => {
  const c = client();
  const anon = await c.req('GET', '/auth/me');
  check('GET /auth/me without session → 401', anon.status === 401 && anon.json?.success === false);

  const invalid = await c.req('POST', '/auth/register', { name: 'A', email: 'nope', password: 'short' });
  check(
    'invalid input → 400 with field errors',
    invalid.status === 400 && Array.isArray(invalid.json?.errors) && invalid.json.errors.length >= 3,
    JSON.stringify(invalid.json),
  );

  const reg = await c.req('POST', '/auth/register', {
    name: 'Smoke Tester',
    email: email.toUpperCase(),
    password: newPassword,
    role: 'ADMIN', // must be ignored
  });
  check('valid registration → 201', reg.status === 201, JSON.stringify(reg.json));
  check('new user is CUSTOMER (role in body ignored)', reg.json?.data?.user?.role === 'CUSTOMER');
  check('email normalized to lowercase', reg.json?.data?.user?.email === email);
  check('response has no password hash', noLeaks(reg.json));
  check(
    'session cookie is HttpOnly + SameSite=Lax',
    /HttpOnly/i.test(reg.setCookie ?? '') && /SameSite=Lax/i.test(reg.setCookie ?? ''),
    reg.setCookie ?? '(no cookie)',
  );

  const me = await c.req('GET', '/auth/me');
  check('registered user is logged in (GET /auth/me → 200)', me.status === 200 && me.json?.data?.user?.email === email);

  const dup = await c.req('POST', '/auth/register', { name: 'Again', email, password: newPassword });
  check('duplicate email → 409', dup.status === 409);
});

await section('Login & logout', async () => {
  const c = client();
  const wrong = await c.req('POST', '/auth/login', { email, password: 'Wrong#Pass1' });
  const unknown = await c.req('POST', '/auth/login', { email: 'nobody@example.com', password: 'Wrong#Pass1' });
  check('wrong password → 401 "Invalid credentials"', wrong.status === 401 && wrong.json?.message === 'Invalid credentials');
  check('unknown email → same 401 message', unknown.status === 401 && unknown.json?.message === wrong.json?.message);

  const ok = await c.req('POST', '/auth/login', { email, password: newPassword });
  check('correct credentials → 200', ok.status === 200 && ok.json?.data?.user?.email === email);
  const sessionCookie = c.cookie;

  const out = await c.req('POST', '/auth/logout');
  check('POST /auth/logout → 200', out.status === 200 && out.json?.success === true);
  check('logout clears the cookie', c.cookie === '');

  c.cookie = sessionCookie; // replay the old cookie
  const replay = await c.req('GET', '/auth/me');
  check('old session cookie is revoked server-side → 401', replay.status === 401);

  const forged = client();
  forged.cookie = sessionCookie.replace(/.$/, (ch) => (ch === 'A' ? 'B' : 'A'));
  const f = await forged.req('GET', '/auth/me');
  check('tampered cookie → 401', f.status === 401);
});

const matrix = [
  { account: 'customer@example.com', role: 'CUSTOMER', expect: { '/customer/dashboard': 200, '/kitchen/dashboard': 403, '/admin/dashboard': 403, '/admin/users': 403 } },
  { account: 'chef@example.com', role: 'CHEF', expect: { '/customer/dashboard': 403, '/kitchen/dashboard': 200, '/admin/dashboard': 403, '/admin/users': 403 } },
  { account: 'admin@example.com', role: 'ADMIN', expect: { '/customer/dashboard': 200, '/kitchen/dashboard': 200, '/admin/dashboard': 200, '/admin/users': 200 } },
];

await section('Role-based access (backend enforcement)', async () => {
  const anon = client();
  for (const path of ['/customer/dashboard', '/kitchen/dashboard', '/admin/dashboard']) {
    const r = await anon.req('GET', path);
    check(`anonymous GET ${path} → 401`, r.status === 401);
  }
  for (const { account, role, expect } of matrix) {
    const c = client();
    const login = await c.req('POST', '/auth/login', { email: account, password: PASSWORD });
    check(`${role} logs in`, login.status === 200 && login.json?.data?.user?.role === role, JSON.stringify(login.json));
    for (const [path, status] of Object.entries(expect)) {
      const r = await c.req('GET', path);
      check(`${role} GET ${path} → ${status}`, r.status === status, `got ${r.status}`);
    }
    await c.req('POST', '/auth/logout');
  }
});

await import('./smoke-phases.mjs').then((m) => m.run({ client, check, section, PASSWORD, API }));

if (CHECK_RATE_LIMIT) {
  await section('Rate limiting', async () => {
    const c = client();
    let limited = null;
    for (let i = 0; i < 200; i++) {
      const r = await c.req('POST', '/auth/login', { email: 'nobody@example.com', password: 'Wrong#Pass1' });
      if (r.status === 429) {
        limited = { attempt: i + 1, json: r.json };
        break;
      }
    }
    check(
      'repeated failed logins → 429 JSON',
      limited !== null && limited.json?.success === false,
      limited ? '' : 'never limited',
    );
    if (limited) console.log(`    (limited after ${limited.attempt} failed attempts)`);
  });
}

console.log(`\n${passed} passed, ${failed} failed`);
process.exit(failed ? 1 : 0);
