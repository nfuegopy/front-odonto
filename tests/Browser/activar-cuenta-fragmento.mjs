/**
 * Regresión de navegador para /activar-cuenta (defectos D1/D2 del 06/12/2026).
 *
 * Requiere: Laravel en BASE_URL (por defecto http://127.0.0.1:8100) y un navegador
 * Chromium (Edge o Chrome) en BROWSER. Usa SOLO un token FICTICIO: abrir la página no
 * consume nada y el POST final recibe 400 de la API (búsqueda sin escritura).
 *
 *   node tests/Browser/activar-cuenta-fragmento.mjs
 *   BROWSER="C:/Program Files/Google/Chrome/Application/chrome.exe" node tests/Browser/activar-cuenta-fragmento.mjs
 *
 * Verifica:
 *  1. el formulario aparece (token capturado);
 *  2. el token desaparece de la URL, de history.state y no se crea otra entrada de historial (D1);
 *  3. un error de validación NO vuelve a montar la página ni muestra "No encontramos un enlace" (D2);
 *  4. un token rechazado por la API muestra el error del enlace, no el aviso de enlace ausente (D2).
 */
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const BASE = process.env.BASE_URL ?? 'http://127.0.0.1:8100';
const BROWSER = process.env.BROWSER ?? 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const PORT = 9400 + Math.floor(Math.random() * 500);
const FAKE = 'FICTICIO_' + 'z'.repeat(34);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const profile = mkdtempSync(join(tmpdir(), 'activar-cuenta-'));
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
  const state = () => evaluate(`({ href: location.href, hash: location.hash, stateUrl: history.state && history.state.url, len: history.length,
      form: !!document.getElementById('password'), ausente: document.body.innerText.includes('No encontramos un enlace'),
      linkError: document.body.innerText.includes('inválido, ya se usó o expiró'), passError: !!document.querySelector('#password-error') })`);
  const typeInto = async (selector, text) => {
    await evaluate(`document.querySelector('${selector}').focus()`);
    await send('Input.insertText', { text });
  };

  await sleep(3000);
  let s = await state();
  check(s.form && !s.ausente, '1. formulario visible: el token se capturó');
  check(!s.hash && !String(s.href).includes(FAKE), '2a. el token no queda en la barra de direcciones');
  check(!String(s.stateUrl ?? '').includes(FAKE), '2b. el token no queda en history.state');
  check(s.len === 1, `2c. sin entradas extra en el historial (length=${s.len})`);

  await typeInto('#password', 'clave-de-prueba-1');
  await typeInto('#password_confirmation', 'otra-distinta-2');
  await evaluate(`document.querySelector('form button[type=submit]').click()`);
  await sleep(2500);
  s = await state();
  check(s.form && !s.ausente && s.passError, '3. error de validación sin perder el token ni mostrar "enlace ausente"');

  await typeInto('#password', 'clave-de-prueba-1');
  await typeInto('#password_confirmation', 'clave-de-prueba-1');
  await evaluate(`document.querySelector('form button[type=submit]').click()`);
  await sleep(3000);
  s = await state();
  check(s.linkError && !s.ausente, '4. token rechazado por la API: se muestra el error del enlace');
  check(!String(s.href).includes(FAKE) && !String(s.stateUrl ?? '').includes(FAKE), '4b. el token sigue fuera de la URL y del historial');
  ws.close();
} finally {
  proc.kill();
  await sleep(500);
  try { rmSync(profile, { recursive: true, force: true }); } catch { /* perfil en uso: se descarta luego */ }
}

console.log(failures ? `\n${failures} verificación(es) fallida(s)` : '\nTodas las verificaciones pasaron');
process.exit(failures ? 1 : 0);
