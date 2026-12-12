#!/usr/bin/env node
// Genera los PDF del manual desde docs/manual/*.md, sin dependencias: conversor Markdown mínimo
// + Chrome headless por el protocolo DevTools (perfil temporal aislado; no toca el perfil del usuario).
//
// Uso (desde sistema-odontologico/frontend):
//   node docs/manual/construir-pdf.mjs [carpeta-de-salida]
// Por defecto escribe en docs/manual/pdf/ (excluida de Git: los PDF se regeneran, no se versionan).
// Requiere Google Chrome instalado (variable CHROME para otra ruta).
import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const DIR = dirname(fileURLToPath(import.meta.url));
const OUT = resolve(process.argv[2] || join(DIR, 'pdf'));
const CHROME = process.env.CHROME || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome', '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'].find(existsSync);
const VERSION = '2.2';
const FECHA = '12/12/2026';
const SISTEMA = 'API 7cfdafa · web 3803b3d';

const DOCUMENTOS = [
  { md: 'MANUAL_USUARIO.md', pdf: 'Manual_Usuario_Completo.pdf', titulo: 'Manual de usuario', sub: 'Todos los roles' },
  { md: 'roles/ADMINISTRADOR_PLATAFORMA.md', pdf: 'Manual_Administrador_Plataforma.pdf', titulo: 'Manual del administrador de plataforma', sub: 'Clínicas, invitaciones y roles' },
  { md: 'roles/ADMINISTRADOR_CLINICA.md', pdf: 'Manual_Administrador_Clinica.pdf', titulo: 'Manual del administrador de clínica', sub: 'Pacientes, profesionales, empleados y agenda' },
  { md: 'roles/ODONTOLOGO.md', pdf: 'Manual_Odontologo.pdf', titulo: 'Manual del odontólogo', sub: 'Agenda y atención clínica' },
  { md: 'roles/RECEPCION.md', pdf: 'Manual_Recepcion.pdf', titulo: 'Manual de recepción', sub: 'Pacientes y turnos' },
];

// ---------------------------------------------------------------- Markdown mínimo
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
function inline(s, base) {
  let t = esc(s)
    .replace(/`([^`]+)`/g, '<code>$1</code>')
    .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
    .replace(/(^|[^*])\*([^*\s][^*]*)\*/g, '$1<em>$2</em>');
  // Enlaces: internos (#ancla) se conservan; a otros .md se resuelven al ancla del documento combinado
  // si existe, y si no quedan como texto.
  t = t.replace(/\[([^\]]+)\]\(([^)]+)\)/g, (_, txt, href) => {
    if (href.startsWith('#')) return `<a href="${href}">${txt}</a>`;
    const ancla = /#([\w-]+)$/.exec(href);
    if (ancla && base.anclasExternas.has(ancla[1])) return `<a href="#${ancla[1]}">${txt}</a>`;
    return `<span class="ref">${txt}</span>`;
  });
  return t;
}
function md(src, rutaMd, base) {
  const dirMd = dirname(join(DIR, rutaMd));
  const L = src.replace(/\r/g, '').split('\n');
  const out = []; const toc = [];
  let titulo = '';
  let i = 0;
  const lista = (ini) => {
    // Listas con anidamiento por indentación (2 espacios); ordenadas o no.
    const html = [];
    const pila = [];
    while (i < L.length && /^\s*([-*]|\d+\.)\s+/.test(L[i])) {
      const m = /^(\s*)([-*]|\d+\.)\s+(.*)$/.exec(L[i]);
      const nivel = Math.floor(m[1].length / 2);
      const tag = /\d/.test(m[2]) ? 'ol' : 'ul';
      while (pila.length > nivel + 1) html.push(`</li></${pila.pop()}>`);
      if (pila.length < nivel + 1) { html.push(`<${tag}>`); pila.push(tag); } else html.push('</li>');
      let texto = m[3]; i++;
      while (i < L.length && /^\s{2,}\S/.test(L[i]) && !/^\s*([-*]|\d+\.)\s+/.test(L[i])) { texto += ' ' + L[i].trim(); i++; }
      html.push(`<li>${inline(texto, base)}`);
    }
    while (pila.length) html.push(`</li></${pila.pop()}>`);
    return html.join('');
  };
  while (i < L.length) {
    const l = L[i];
    let m;
    if (/^\s*$/.test(l)) { i++; continue; }
    if ((m = /^<a id="([\w-]+)"><\/a>$/.exec(l.trim()))) { out.push(`<a id="${m[1]}"></a>`); i++; continue; }
    if ((m = /^(#{1,4}) (.+)$/.exec(l))) {
      const nivel = m[1].length;
      if (nivel === 1) { titulo = m[2]; i++; continue; }
      // El índice del Markdown se reemplaza por el índice generado del PDF.
      if (m[2] === 'Índice') { i++; while (i < L.length && !/^(---+|<a id=|#{1,3} )/.test(L[i].trim())) i++; continue; }
      const id = `h${toc.length}-${m[2].toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').slice(0, 40)}`;
      if (nivel <= 3) toc.push({ nivel, texto: m[2], id });
      out.push(`<h${nivel} id="${id}">${inline(m[2], base)}</h${nivel}>`); i++; continue;
    }
    if (/^---+$/.test(l.trim())) { i++; continue; }
    if ((m = /^!\[([^\]]*)\]\(([^)]+)\)$/.exec(l.trim()))) {
      const src = pathToFileURL(resolve(dirMd, m[2])).href;
      out.push(`<figure><img src="${src}" alt="${esc(m[1])}"><figcaption>${inline(m[1], base)}</figcaption></figure>`); i++; continue;
    }
    if (l.startsWith('```')) {
      const b = []; i++;
      while (i < L.length && !L[i].startsWith('```')) b.push(L[i++]);
      i++; out.push(`<pre>${esc(b.join('\n'))}</pre>`); continue;
    }
    if (l.startsWith('>')) {
      const b = [];
      while (i < L.length && L[i].startsWith('>')) b.push(L[i++].replace(/^>\s?/, ''));
      const html = md(b.join('\n'), rutaMd, base).html;
      out.push(`<aside class="nota">${html}</aside>`); continue;
    }
    if (l.startsWith('|')) {
      const filas = [];
      while (i < L.length && L[i].startsWith('|')) filas.push(L[i++]);
      const celdas = (f) => f.trim().replace(/^\||\|$/g, '').split(/(?<!\\)\|/).map((c) => c.trim().replace(/\\\|/g, '|'));
      const cab = celdas(filas[0]);
      const cuerpo = filas.slice(2).map(celdas);
      const sinCab = cab.every((c) => c === '');
      out.push(`<table>${sinCab ? '' : `<thead><tr>${cab.map((c) => `<th>${inline(c, base)}</th>`).join('')}</tr></thead>`}<tbody>${cuerpo.map((r) => `<tr>${r.map((c) => `<td>${inline(c, base)}</td>`).join('')}</tr>`).join('')}</tbody></table>`);
      continue;
    }
    if (/^\s*([-*]|\d+\.)\s+/.test(l)) { out.push(lista()); continue; }
    const p = [l.trim()]; i++;
    while (i < L.length && L[i].trim() && !/^(#|!\[|```|>|\||\s*([-*]|\d+\.)\s|<a id=)/.test(L[i])) p.push(L[i++].trim());
    out.push(`<p>${inline(p.join(' '), base)}</p>`);
  }
  return { titulo, html: out.join('\n'), toc };
}

const CSS = `
@page { size: A4; margin: 18mm 16mm 18mm 16mm; }
* { box-sizing: border-box; }
body { font: 10.5pt/1.5 "Segoe UI", Roboto, Arial, sans-serif; color: #1d2b36; margin: 0; }
.portada { height: 245mm; display: flex; flex-direction: column; justify-content: center; page-break-after: always; border-left: 6px solid #137E81; padding-left: 14mm; }
.portada h1 { font-size: 28pt; margin: 0 0 6px; color: #0F3D4C; line-height: 1.15; }
.portada .sub { font-size: 14pt; color: #137E81; margin: 0 0 30px; }
.portada .meta { font-size: 10pt; color: #50606d; line-height: 1.8; }
.portada .aviso { margin-top: 40px; font-size: 9pt; color: #6b7a86; max-width: 140mm; }
nav.toc { page-break-after: always; }
nav.toc h2 { margin-top: 0; }
nav.toc ol { list-style: none; padding: 0; margin: 0; }
nav.toc li { margin: 3px 0; }
nav.toc li.n3 { padding-left: 16px; font-size: 9.5pt; color: #50606d; }
nav.toc a { color: inherit; text-decoration: none; }
h2 { font-size: 16pt; color: #0F3D4C; border-bottom: 2px solid #137E81; padding-bottom: 4px; margin: 26px 0 10px; page-break-after: avoid; }
h3 { font-size: 12.5pt; color: #0F3D4C; margin: 18px 0 6px; page-break-after: avoid; }
h4 { font-size: 11pt; margin: 14px 0 4px; page-break-after: avoid; }
p { margin: 6px 0; }
ul, ol { margin: 6px 0 6px 20px; padding: 0; }
li { margin: 2px 0; }
code { font-family: Consolas, monospace; font-size: 9.5pt; background: #EEF3F5; padding: 0 4px; border-radius: 3px; }
pre { font: 9pt/1.45 Consolas, monospace; background: #F4F7F8; border: 1px solid #DCE4E8; border-radius: 6px; padding: 10px; white-space: pre-wrap; page-break-inside: avoid; }
table { border-collapse: collapse; width: 100%; margin: 8px 0 12px; font-size: 9.5pt; page-break-inside: auto; }
th, td { border: 1px solid #D5DEE3; padding: 5px 7px; text-align: left; vertical-align: top; }
th { background: #E6F4F3; color: #0F3D4C; }
tr { page-break-inside: avoid; }
figure { margin: 10px 0 14px; page-break-inside: avoid; text-align: center; }
figure img { max-width: 100%; max-height: 118mm; border: 1px solid #D5DEE3; border-radius: 6px; }
figcaption { font-size: 8.5pt; color: #50606d; margin-top: 4px; }
aside.nota { border-left: 4px solid #E8A33D; background: #FFF8EC; padding: 6px 12px; margin: 10px 0; border-radius: 0 6px 6px 0; page-break-inside: avoid; }
aside.nota p { margin: 4px 0; }
a { color: #137E81; text-decoration: none; }
.ref { font-style: italic; }
`;

function documentoHtml(d, base) {
  const { titulo, html, toc } = md(readFileSync(join(DIR, d.md), 'utf8'), d.md, base);
  const indice = toc.filter((t) => t.nivel <= 3).map((t) => `<li class="n${t.nivel}"><a href="#${t.id}">${esc(t.texto)}</a></li>`).join('');
  return `<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>${esc(titulo || d.titulo)}</title><style>${CSS}</style></head><body>
<section class="portada"><h1>${esc(d.titulo)}</h1><p class="sub">${esc(d.sub)}</p>
<div class="meta">Sistema odontológico (nombre comercial pendiente)<br>Versión del manual ${VERSION} · ${FECHA}<br>Versión del sistema documentada: ${SISTEMA}</div>
<p class="aviso">Todas las personas, documentos, correos y clínicas de los ejemplos y capturas son ficticios. Documento de uso interno: no contiene contraseñas ni credenciales.</p></section>
<nav class="toc"><h2>Índice</h2><ol>${indice}</ol></nav>
${html}</body></html>`;
}

async function main() {
  if (!CHROME) throw new Error('No se encontró Chrome (variable CHROME).');
  mkdirSync(OUT, { recursive: true });
  const htmlDir = mkdtempSync(join(tmpdir(), 'manual-html-'));
  // Anclas del manual completo (para resolver enlaces desde los manuales por rol cuando estén en el mismo PDF).
  const anclas = new Set([...readFileSync(join(DIR, 'MANUAL_USUARIO.md'), 'utf8').matchAll(/<a id="([\w-]+)">/g)].map((m) => m[1]));
  const perfil = mkdtempSync(join(tmpdir(), 'manual-chrome-'));
  const port = 9500 + Math.floor(Math.random() * 400);
  const proc = spawn(CHROME, ['--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${perfil}`, '--no-first-run', '--disable-extensions', '--allow-file-access-from-files', 'about:blank'], { stdio: 'ignore' });
  try {
    let target;
    for (let k = 0; k < 50 && !target; k++) {
      try { target = (await (await fetch(`http://127.0.0.1:${port}/json`)).json()).find((t) => t.type === 'page'); } catch { await new Promise((r) => setTimeout(r, 200)); }
    }
    const ws = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((r) => ws.addEventListener('open', r, { once: true }));
    let id = 0; const pend = new Map(); const esperas = [];
    ws.addEventListener('message', (e) => {
      const m = JSON.parse(e.data);
      if (m.id && pend.has(m.id)) { const p = pend.get(m.id); pend.delete(m.id); m.error ? p.j(new Error(m.error.message)) : p.r(m.result); }
      if (m.method === 'Page.loadEventFired') esperas.splice(0).forEach((r) => r());
    });
    const send = (method, params = {}) => new Promise((r, j) => { const n = ++id; pend.set(n, { r, j }); ws.send(JSON.stringify({ id: n, method, params })); });
    await send('Page.enable');
    for (const d of DOCUMENTOS) {
      const base = { anclasExternas: d.md === 'MANUAL_USUARIO.md' ? anclas : new Set() };
      const archivo = join(htmlDir, d.pdf.replace('.pdf', '.html'));
      writeFileSync(archivo, documentoHtml(d, base));
      const cargado = new Promise((r) => esperas.push(r));
      await send('Page.navigate', { url: pathToFileURL(archivo).href });
      await cargado; await new Promise((r) => setTimeout(r, 600));
      const { data } = await send('Page.printToPDF', {
        printBackground: true, preferCSSPageSize: true, displayHeaderFooter: true,
        headerTemplate: '<div></div>',
        footerTemplate: `<div style="font:8px Segoe UI,Arial;color:#6b7a86;width:100%;padding:0 16mm;display:flex;justify-content:space-between"><span>${esc(d.titulo)} · v${VERSION} · ${FECHA}</span><span><span class="pageNumber"></span> / <span class="totalPages"></span></span></div>`,
        generateDocumentOutline: true,
      });
      writeFileSync(join(OUT, d.pdf), Buffer.from(data, 'base64'));
      console.log('✓', d.pdf);
    }
    ws.close();
  } finally {
    proc.kill();
    await new Promise((r) => setTimeout(r, 400));
    for (const p of process.env.CONSERVAR_HTML ? [perfil] : [perfil, htmlDir]) try { rmSync(p, { recursive: true, force: true }); } catch { /* */ }
    if (process.env.CONSERVAR_HTML) console.log('HTML intermedio:', htmlDir);
  }
}

main().catch((e) => { console.error('ERROR:', e.message); process.exitCode = 1; });
