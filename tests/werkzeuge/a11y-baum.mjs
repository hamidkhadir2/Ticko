// Barrierefreiheit: liest den Accessibility-Baum (das, was Screenreader „sehen“) und meldet
// Bedienelemente ohne Namen, Bilder ohne Alternativtext, fehlende Orientierungsbereiche und
// Sprünge in der Überschriften-Reihenfolge.
//
// Aufruf:  node a11y-baum.mjs [ziele…] [--details]
//   ziele: Seitennamen (login.php), URLs oder ein Ordner mit gespeicherten Seiten
//   --details: zusätzlich den gekürzten Baum jeder Seite ausgeben
import { starteChrome, zieleAus, kurzname } from './cdp.mjs';

const details = process.argv.includes('--details');
const ziele = zieleAus(process.argv.slice(2).filter((a) => a !== '--details'));
const WICHTIG = new Set(['banner', 'navigation', 'main', 'contentinfo', 'complementary', 'region', 'search', 'form', 'heading',
  'link', 'button', 'textbox', 'searchbox', 'combobox', 'checkbox', 'table', 'columnheader', 'image', 'img', 'status', 'alert', 'dialog']);
const INTERAKTIV = new Set(['link', 'button', 'textbox', 'searchbox', 'combobox', 'checkbox']);

const chrome = await starteChrome();
await chrome.cdp('Accessibility.enable');
let seitenMitBefund = 0;

for (const url of ziele) {
  await chrome.lade(url, 1000);
  const { nodes } = (await chrome.cdp('Accessibility.getFullAXTree')).result;
  const nachId = new Map(nodes.map((k) => [k.nodeId, k]));
  const probleme = new Set();
  const ebenen = [];
  const zeilen = [];

  const gehe = (k, tiefe) => {
    if (!k) return;
    const rolle = k.role?.value ?? '';
    const name = (k.name?.value ?? '').replace(/\s+/g, ' ').trim();
    if (!k.ignored && WICHTIG.has(rolle)) {
      const props = Object.fromEntries((k.properties ?? []).map((p) => [p.name, p.value?.value]));
      if (rolle === 'heading') ebenen.push(props.level);
      if (INTERAKTIV.has(rolle) && !name) probleme.add(`${rolle} ohne Namen`);
      if ((rolle === 'image' || rolle === 'img') && !name) probleme.add('Bild ohne Alternativtext');
      zeilen.push(`${'  '.repeat(Math.min(tiefe, 6))}${rolle}${rolle === 'heading' ? ` h${props.level}` : ''}: „${name.slice(0, 70)}“`);
      tiefe++;
    }
    for (const kind of k.childIds ?? []) gehe(nachId.get(kind), tiefe);
  };
  gehe(nodes[0], 0);

  if (ebenen.filter((l) => l === 1).length !== 1) probleme.add(`${ebenen.filter((l) => l === 1).length}× h1 (erwartet: genau 1)`);
  ebenen.forEach((l, i) => { if (i && l > ebenen[i - 1] + 1) probleme.add(`Überschrift springt h${ebenen[i - 1]} → h${l}`); });
  const rollen = new Set(nodes.filter((k) => !k.ignored).map((k) => k.role?.value));
  for (const bereich of ['main', 'navigation', 'contentinfo']) if (!rollen.has(bereich)) probleme.add(`Bereich „${bereich}“ fehlt`);

  if (probleme.size) seitenMitBefund++;
  console.log(`${probleme.size ? '!!' : 'OK'}  ${kurzname(url).padEnd(40)} ${[...probleme].join(' · ')}`);
  if (details) console.log(zeilen.join('\n') + '\n');
}
chrome.beenden();
console.log(`== ${ziele.length - seitenMitBefund} von ${ziele.length} Seiten ohne Befund`);
process.exit(seitenMitBefund ? 1 : 0);
