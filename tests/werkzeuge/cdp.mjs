// Gemeinsames Hilfsmodul: startet ein unsichtbares Chrome und spricht es über das
// DevTools-Protokoll (CDP) an. Wird von allen *.mjs-Werkzeugen in diesem Ordner benutzt.
//
// Chrome-Pfad: Umgebungsvariable CHROME_PATH, sonst der Standardpfad unter Windows.
import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, readdirSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const CHROME = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
export const STANDARD_URL = (process.env.TICKO_URL || 'http://127.0.0.1:8000/').replace(/\/?$/, '/');

export const warte = (ms) => new Promise((r) => setTimeout(r, ms));

/** Startet Chrome und liefert Funktionen zum Steuern. Am Ende immer beenden() aufrufen. */
export async function starteChrome({ fenster = '1280,900' } = {}) {
  if (!existsSync(CHROME)) throw new Error(`Chrome nicht gefunden: ${CHROME} (CHROME_PATH setzen)`);
  const port = 9300 + Math.floor(Math.random() * 600);
  const profil = mkdtempSync(join(tmpdir(), 'ticko-cdp-'));
  const prozess = spawn(CHROME, ['--headless=new', '--disable-gpu', '--hide-scrollbars',
    `--remote-debugging-port=${port}`, `--user-data-dir=${profil}`, `--window-size=${fenster}`, 'about:blank'], { stdio: 'ignore' });

  let ziel;
  for (let i = 0; i < 60 && !ziel; i++) {
    await warte(250);
    try { ziel = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find((t) => t.type === 'page'); } catch { /* Chrome startet noch */ }
  }
  if (!ziel) { prozess.kill(); throw new Error('Chrome hat nicht geantwortet'); }

  const ws = new WebSocket(ziel.webSocketDebuggerUrl);
  await new Promise((r) => ws.addEventListener('open', r, { once: true }));
  let nr = 0;
  const offen = new Map();
  const ereignisse = [];
  ws.addEventListener('message', (e) => {
    const m = JSON.parse(e.data);
    if (m.id && offen.has(m.id)) { offen.get(m.id)(m); offen.delete(m.id); } else if (m.method) ereignisse.push(m.method);
  });

  /** Sendet einen CDP-Befehl und wartet auf die Antwort. */
  const cdp = (method, params = {}) => new Promise((r) => { const id = ++nr; offen.set(id, r); ws.send(JSON.stringify({ id, method, params })); });

  /** Öffnet eine Seite und wartet, bis sie geladen ist (plus kurze Nachlaufzeit für JS). */
  const lade = async (url, nachlauf = 600) => {
    ereignisse.length = 0;
    await cdp('Page.navigate', { url });
    for (let i = 0; i < 80 && !ereignisse.includes('Page.loadEventFired'); i++) await warte(100);
    await warte(nachlauf);
  };

  /** Führt JavaScript in der Seite aus und gibt das Ergebnis zurück. */
  const auswerten = async (ausdruck) => (await cdp('Runtime.evaluate', { returnByValue: true, expression: ausdruck })).result.result.value;

  const beenden = () => {
    try { ws.close(); } catch { /* schon zu */ }
    prozess.kill();
    try { rmSync(profil, { recursive: true, force: true }); } catch { /* Chrome hält Dateien evtl. noch */ }
  };

  await cdp('Page.enable');
  return { cdp, lade, auswerten, beenden, ereignisse };
}

/**
 * Macht aus Kommandozeilen-Argumenten eine URL-Liste:
 *  - URL (http…)          → unverändert
 *  - Ordner               → alle *.html darin (z. B. von gesamtcheck.py --speichern)
 *  - Seitenname (login.php) → STANDARD_URL + Name
 */
export function zieleAus(argumente, standard = ['login.php', 'impressum.php', 'datenschutz.php']) {
  const liste = argumente.length ? argumente : standard;
  return liste.flatMap((a) => {
    if (/^https?:\/\//.test(a) || a.startsWith('file:')) return [a];
    if (existsSync(a) && !a.endsWith('.html')) {
      return readdirSync(a).filter((f) => f.endsWith('.html')).sort().map((f) => pathToFileURL(resolve(a, f)).href);
    }
    if (a.endsWith('.html') && existsSync(a)) return [pathToFileURL(resolve(a)).href];
    return [STANDARD_URL + a.replace(/^\//, '')];
  });
}

/** Kurzer Name einer URL für die Ausgabe. */
export const kurzname = (url) => decodeURIComponent(url.replace(/^.*\//, '')) || url;
