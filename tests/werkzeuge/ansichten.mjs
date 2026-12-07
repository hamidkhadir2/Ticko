// Bildschirmfotos für die Sichtprüfung:
//   kontrast-*.png  Windows-Kontrastmodus (forced-colors: active)
//   zoom200-*.png   200 % Zoom (entspricht 640 px Breite bei doppelter Pixeldichte)
//   handy-*.png     Smartphone (390 px)
//
// Aufruf:  node ansichten.mjs <ausgabeordner> [ziele…]
import { mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { starteChrome, zieleAus, kurzname } from './cdp.mjs';

const [ordner, ...rest] = process.argv.slice(2);
if (!ordner) { console.error('Aufruf: node ansichten.mjs <ausgabeordner> [ziele…]'); process.exit(2); }
mkdirSync(ordner, { recursive: true });
const ziele = zieleAus(rest);
const BEWEGUNG_AUS = { name: 'prefers-reduced-motion', value: 'reduce' };   // keine halben Animationen auf den Fotos
const MODI = [
  { name: 'kontrast', breite: 1280, hoehe: 800, faktor: 1, media: [{ name: 'forced-colors', value: 'active' }, BEWEGUNG_AUS] },
  { name: 'zoom200', breite: 640, hoehe: 900, faktor: 2, media: [BEWEGUNG_AUS] },
  { name: 'handy', breite: 390, hoehe: 844, faktor: 2, media: [BEWEGUNG_AUS] },
];

const chrome = await starteChrome();
for (const modus of MODI) {
  await chrome.cdp('Emulation.setDeviceMetricsOverride', { width: modus.breite, height: modus.hoehe, deviceScaleFactor: modus.faktor, mobile: false });
  await chrome.cdp('Emulation.setEmulatedMedia', { features: modus.media });
  for (const url of ziele) {
    await chrome.lade(url, 800);
    const bild = await chrome.cdp('Page.captureScreenshot', { format: 'png' });
    const datei = join(ordner, `${modus.name}-${kurzname(url).replace(/[^\w.-]+/g, '_').replace(/\.(php|html)$/, '')}.png`);
    writeFileSync(datei, Buffer.from(bild.result.data, 'base64'));
    console.log('gespeichert:', datei);
  }
}
chrome.beenden();
