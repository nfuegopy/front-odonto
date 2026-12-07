/**
 * Regresión de navegador para /activar-cuenta: volver desde /login y recargar.
 *
 * Escenario del defecto (06/12/2026): el usuario abre el enlace, va a "Iniciar sesión"
 * y vuelve con Atrás. Inertia restaura la página desde history.state y vuelve a montar
 * el componente: con el token guardado solo en el estado del componente se perdía y se
 * mostraba "enlace ausente"; además el token quedaba en history.state.url.
 *
 * Usa SOLO un token FICTICIO (abrir la página no consume nada; no se envía el formulario).
 *   node tests/Browser/activar-cuenta-volver.mjs
 *   BROWSER="C:/Program Files/Google/Chrome/Application/chrome.exe" node tests/Browser/activar-cuenta-volver.mjs
 */
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const BASE = process.env.BASE_URL ?? 'http://127.0.0.1:8100';
const BROWSER = process.env.BROWSER ?? 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const PORT = 9900 + Math.floor(Math.random() * 90);
const FAKE = 'FICTICIO_volver_' + 'q'.repeat(28);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const profile = mkdtempSync(join(tmpdir(), 'activar-volver-'));
const proc = spawn(BROWSER, ['--headless=new', '--disable-gpu', '--no-first-run', `--user-data-dir=${profile}`, `--remote-debugging-port=${PORT}`, 'about:blank'], { stdio: 'ignore' });

let failures = 0;
const check = (ok, label) => { console.log(`${ok ? '✓' : '✗'} ${label}`); if (!ok) failures++; };

try {
  let tab = null;
  for (let i = 0; i < 30 && !tab; i++) {
    try { tab = await fetch(`http://127.0.0.1:${PORT}/json/new?${BASE}/activar-cuenta%23token=${FAKE}`, { method: 'PUT' }).then((r) => r.json()); } catch { await sleep(300); }
  }
  const ws = new WebSocket(tab.webSocketDebuggerUrl);
  await new Promise((r) => (ws.onopen = r));
  let id = 0; const pending = new Map();
  ws.onmessage = (e) => { const m = JSON.parse(e.data); if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); } };
  const send = (method, params = {}) => new Promise((r) => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
  const evaluate = async (expression) => (await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true })).result?.result?.value;
  const state = () => evaluate(`({ path: location.pathname, href: location.href, stateUrl: history.state && history.state.url,
      form: !!document.getElementById('password'), ausente: document.body.innerText.includes('No encontramos un enlace') })`);
  const leaks = (s) => String(s.href).includes(FAKE) || String(s.stateUrl ?? '').includes(FAKE);

  await sleep(3000);
  let s = await state();
  check(s.form && !s.ausente && !leaks(s), '1. formulario visible y token fuera de URL/historial');

  // Navegación Inertia a /login (enlace "Iniciar sesión") y vuelta con Atrás.
  await evaluate(`[...document.querySelectorAll('a')].find(a => a.getAttribute('href')?.endsWith('/login'))?.click()`);
  await sleep(2500);
  s = await state();
  check(s.path === '/login', `2. navegó a /login (${s.path})`);

  await evaluate('history.back()');
  await sleep(2500);
  s = await state();
  check(s.path === '/activar-cuenta', `3. volvió a /activar-cuenta (${s.path})`);
  check(s.form && !s.ausente, '4. tras volver, el formulario sigue disponible (sin "enlace ausente")');
  check(!leaks(s), '5. el token no reaparece en la URL ni en history.state');

  // Una recarga completa pierde la memoria de la pestaña: debe mostrar la guía, sin formulario.
  await evaluate('location.reload()');
  await sleep(3000);
  s = await state();
  check(!s.form && s.ausente && !leaks(s), '6. tras recargar sin enlace: aviso claro, sin formulario ni token');
  ws.close();
} finally {
  proc.kill();
  await sleep(500);
  try { rmSync(profile, { recursive: true, force: true }); } catch { /* perfil en uso */ }
}

console.log(failures ? `\n${failures} verificación(es) fallida(s)` : '\nTodas las verificaciones pasaron');
process.exit(failures ? 1 : 0);
