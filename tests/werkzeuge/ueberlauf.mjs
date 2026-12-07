// Responsive / WCAG 1.4.10 (Reflow): prüft, ob eine Seite breiter als das Fenster wird
// (waagerechtes Scrollen der ganzen Seite). Breiten: Handy 390, 200 % Zoom 640, Desktop 1280.
//
// Aufruf:  node ueberlauf.mjs [ziele…]
//   ziele: Seitennamen (login.php), URLs oder ein Ordner mit gespeicherten Seiten
import { starteChrome, zieleAus, kurzname } from './cdp.mjs';

const BREITEN = [390, 640, 1280];
const ziele = zieleAus(process.argv.slice(2));
const chrome = await starteChrome();
let funde = 0;

for (const breite of BREITEN) {
  await chrome.cdp('Emulation.setDeviceMetricsOverride', { width: breite, height: 900, deviceScaleFactor: 1, mobile: false });
  for (const url of ziele) {
    await chrome.lade(url, 300);
    const ergebnis = await chrome.auswerten(`(() => {
      const w = document.documentElement.scrollWidth;
      // das erste Element, das über den rechten Rand hinausragt (Hinweis auf die Ursache)
      const t = [...document.querySelectorAll('body *')].find((e) => e.getBoundingClientRect().right > innerWidth + 1);
      return { w, taeter: t ? t.tagName.toLowerCase() + '.' + String(t.className).split(' ')[0] : '' };
    })()`);
    if (ergebnis.w > breite) {
      funde++;
      console.log(`!!  ${String(breite).padStart(4)} px  ${kurzname(url).padEnd(40)} Seite ${ergebnis.w} px breit (z. B. ${ergebnis.taeter})`);
    }
  }
}
chrome.beenden();
console.log(`== ${funde} Überläufe bei ${ziele.length} Seiten × ${BREITEN.length} Breiten`);
process.exit(funde ? 1 : 0);
