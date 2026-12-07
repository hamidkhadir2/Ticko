// CSS-Regressionstest, Teil 1: speichert für jedes Element (inkl. ::before/::after) die
// berechneten Stile und die Position – je Seite in drei Breiten. Vor und nach einer
// CSS-Änderung ausführen und mit stilvergleich.py vergleichen.
//
// Aufruf:  node stilabbild.mjs <ausgabe.json> [ziele…]
//   Am aussagekräftigsten mit gespeicherten Seiten aller Rollen:
//   python gesamtcheck.py --speichern ausgabe/seiten   →   node stilabbild.mjs vorher.json ausgabe/seiten
import { writeFileSync } from 'node:fs';
import { starteChrome, zieleAus, kurzname } from './cdp.mjs';

const [ausgabe, ...rest] = process.argv.slice(2);
if (!ausgabe) { console.error('Aufruf: node stilabbild.mjs <ausgabe.json> [ziele…]'); process.exit(2); }
const ziele = zieleAus(rest);
const BREITEN = [1280, 820, 390];
const EIGENSCHAFTEN = ['display', 'position', 'top', 'right', 'bottom', 'left', 'width', 'height',
  'margin-top', 'margin-right', 'margin-bottom', 'margin-left', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
  'border-top-width', 'border-right-width', 'border-bottom-width', 'border-left-width', 'border-top-style', 'border-top-color',
  'border-left-color', 'border-top-left-radius', 'background-color', 'background-image', 'color', 'font-family', 'font-size',
  'font-weight', 'line-height', 'letter-spacing', 'text-transform', 'text-decoration-line', 'text-align', 'opacity', 'box-shadow',
  'transform', 'grid-template-columns', 'flex-direction', 'flex-wrap', 'gap', 'justify-content', 'align-items', 'overflow-x',
  'overflow-y', 'z-index', 'visibility', 'white-space', 'outline-style', 'cursor', 'content', 'list-style-type', 'vertical-align',
  'animation-name', 'transition-property', 'filter', 'fill', 'stroke'];

const AUSDRUCK = `(() => {
  const P = ${JSON.stringify(EIGENSCHAFTEN)};
  return [document.documentElement, ...document.querySelectorAll('body, body *')].map((el, i) => {
    const r = el.getBoundingClientRect();
    const k = el.className;
    const eintrag = { i, tag: el.tagName, cls: String(k && k.baseVal !== undefined ? k.baseVal : k).slice(0, 40),
                      box: [r.x, r.y, r.width, r.height].map(Math.round).join(',') };
    for (const pseudo of ['', '::before', '::after']) {
      const cs = getComputedStyle(el, pseudo || null);
      if (pseudo && (cs.content === 'none' || cs.content === 'normal')) continue;
      eintrag[pseudo || 'el'] = P.map((p) => cs.getPropertyValue(p)).join('|');
    }
    return eintrag;
  });
})()`;

const chrome = await starteChrome();
await chrome.cdp('Network.enable');
await chrome.cdp('Network.setCacheDisabled', { cacheDisabled: true });
const daten = {};
for (const url of ziele) {
  for (const breite of BREITEN) {
    await chrome.cdp('Emulation.setDeviceMetricsOverride', { width: breite, height: 900, deviceScaleFactor: 1, mobile: false });
    await chrome.cdp('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    await chrome.lade(url, 600);
    daten[`${kurzname(url)}@${breite}`] = await chrome.auswerten(AUSDRUCK);
  }
}
chrome.beenden();
writeFileSync(ausgabe, JSON.stringify({ eigenschaften: EIGENSCHAFTEN, daten }));
console.log(`gespeichert: ${Object.keys(daten).length} Ansichten → ${ausgabe}`);
